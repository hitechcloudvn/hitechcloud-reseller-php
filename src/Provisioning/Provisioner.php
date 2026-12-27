<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Provisioning;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Exception\UnsupportedOperationException;
use HiTechCloud\Reseller\Group\Group;

/**
 * Platform-neutral lifecycle for one upstream service on my.hitechcloud.vn.
 *
 * Mapping (honest, no simulated success):
 *  create     -> POST /order/{product_id} (+ POST /invoice/{id}/credit when pay_with_credit)
 *  renew      -> POST /service/{id}/renew (+ credit)
 *  terminate  -> POST /service/{id}/cancel immediate=true
 *  cancel at period end -> POST /service/{id}/cancel immediate=false
 *  change package -> POST /service/{id}/upgrade {package, cycle, send:true} (+ credit)
 *  suspend/unsuspend -> group strategy: VM suspend/unsuspend, power off/on, or UnsupportedOperationException
 */
class Provisioner
{
    public function __construct(private readonly Api $api, private readonly Group $group)
    {
    }

    public function api(): Api
    {
        return $this->api;
    }

    public function group(): Group
    {
        return $this->group;
    }

    /**
     * @param array<int|string, mixed> $custom config options as the API expects them: custom[<option id>] = value
     */
    public function create(int $productId, string $cycle, ?string $domain = null, array $custom = [], ?string $promocode = null): OrderResult
    {
        if ($productId <= 0) {
            throw new ResellerException('Upstream product id is not set for this product.');
        }
        $body = ['cycle' => $cycle];
        if ($domain !== null && $domain !== '') {
            $body['domain'] = $domain;
        }
        if ($custom !== []) {
            $body['custom'] = $custom;
        }
        if ($promocode !== null && $promocode !== '') {
            $body['promocode'] = $promocode;
        }
        if ($this->api->config()->payMethod !== null) {
            $body['pay_method'] = $this->api->config()->payMethod;
        }
        $result = OrderResult::fromResponse($this->api->post('order/' . $productId, $body));
        if ($result->firstItemId() === null) {
            throw new ResellerException('The order was accepted (order ' . ($result->orderNumber ?? '?') . ') but no service id was returned; check the order on my.hitechcloud.vn before retrying.', $result->raw);
        }

        return $this->payIfConfigured($result);
    }

    /** @return array<mixed> */
    public function details(int $serviceId): array
    {
        $data = $this->api->get('service/' . $serviceId);

        return (array) ($data['service'] ?? $data);
    }

    public function status(int $serviceId): string
    {
        return (string) ($this->details($serviceId)['status'] ?? 'Unknown');
    }

    public function renew(int $serviceId): OrderResult
    {
        $raw = $this->api->post('service/' . $serviceId . '/renew');

        return $this->payIfConfigured(OrderResult::fromResponse($raw));
    }

    /** @return array<mixed> */
    public function terminate(int $serviceId, string $reason = 'Terminated by reseller'): array
    {
        return $this->api->post('service/' . $serviceId . '/cancel', ['immediate' => 'true', 'reason' => $reason]);
    }

    /** @return array<mixed> */
    public function cancelAtPeriodEnd(int $serviceId, string $reason = 'Cancelled by reseller'): array
    {
        return $this->api->post('service/' . $serviceId . '/cancel', ['immediate' => 'false', 'reason' => $reason]);
    }

    /** @return array<mixed> */
    public function upgradeOptions(int $serviceId): array
    {
        return $this->api->get('service/' . $serviceId . '/upgrade');
    }

    /**
     * @param array<int|string, mixed> $resources config option changes: [option id => item id or qty]
     */
    public function changePackage(int $serviceId, ?int $newProductId, ?string $cycle = null, array $resources = [], bool $send = true): OrderResult
    {
        $body = ['send' => $send];
        if ($newProductId !== null && $newProductId > 0) {
            $body['package'] = $newProductId;
        }
        if ($cycle !== null && $cycle !== '') {
            $body['cycle'] = $cycle;
        }
        if ($resources !== []) {
            $body['resources'] = $resources;
        }
        if (!isset($body['package']) && !isset($body['resources'])) {
            throw new ResellerException('Nothing to change: no new upstream product and no resource changes.');
        }
        $raw = $this->api->post('service/' . $serviceId . '/upgrade', $body);
        $result = OrderResult::fromResponse($raw);

        return $send ? $this->payIfConfigured($result) : $result;
    }

    /** @return array<mixed> */
    public function changeCycle(int $serviceId, string $cycle): array
    {
        return $this->api->post('service/' . $serviceId . '/cycle', ['cycle' => $cycle]);
    }

    /** @return array<mixed> */
    public function setLabel(int $serviceId, string $label): array
    {
        return $this->api->post('service/' . $serviceId . '/label', ['label' => $label]);
    }

    /**
     * Suspend upstream according to the group strategy.
     *
     * @return string human-readable summary of what was done
     */
    public function suspend(int $serviceId): string
    {
        return match ($this->group->suspendStrategy) {
            Group::SUSPEND_VM => $this->eachVm($serviceId, 'suspend'),
            Group::SUSPEND_POWER => $this->power($serviceId, 'poweroff'),
            default => throw new UnsupportedOperationException(
                'The HiTechCloud User API cannot suspend ' . $this->group->titleEn . ' services. The upstream service keeps running and stays billed; '
                . 'suspend it locally only if you accept that, or cancel it.'
            ),
        };
    }

    public function unsuspend(int $serviceId): string
    {
        return match ($this->group->suspendStrategy) {
            Group::SUSPEND_VM => $this->eachVm($serviceId, 'unsuspend'),
            Group::SUSPEND_POWER => $this->power($serviceId, 'poweron'),
            default => throw new UnsupportedOperationException(
                'The HiTechCloud User API cannot unsuspend ' . $this->group->titleEn . ' services (they were never suspended upstream).'
            ),
        };
    }

    /** @return list<array<string, mixed>> */
    public function listVms(int $serviceId): array
    {
        $data = $this->api->get('service/' . $serviceId . '/vms');
        $vms = $data['vms'] ?? $data;
        $out = [];
        foreach ((array) $vms as $key => $vm) {
            if (is_array($vm)) {
                $vm['id'] = $vm['id'] ?? $key;
                $out[] = $vm;
            }
        }

        return $out;
    }

    /** @return array<mixed> */
    public function vmAction(int $serviceId, string $vmId, string $action): array
    {
        if (!in_array($action, ['start', 'stop', 'reboot', 'shutdown', 'suspend', 'unsuspend'], true)) {
            throw new ResellerException('Unknown VM action: ' . $action);
        }

        return $this->api->post('service/' . $serviceId . '/vms/' . rawurlencode($vmId) . '/' . $action);
    }

    public function payIfConfigured(OrderResult $result): OrderResult
    {
        return (new InvoicePayer($this->api))->pay($result);
    }

    private function eachVm(int $serviceId, string $action): string
    {
        $vms = $this->listVms($serviceId);
        if ($vms === []) {
            throw new ResellerException('Service ' . $serviceId . ' has no virtual machines to ' . $action . '.');
        }
        $done = [];
        foreach ($vms as $vm) {
            $this->vmAction($serviceId, (string) $vm['id'], $action);
            $done[] = (string) $vm['id'];
        }

        return ucfirst($action) . ' sent for VM ' . implode(', ', $done) . '.';
    }

    private function power(int $serviceId, string $action): string
    {
        $this->api->post('service/' . $serviceId . '/' . $action);

        return ($action === 'poweroff' ? 'Power off' : 'Power on') . ' sent for service ' . $serviceId . '.';
    }
}
