<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Actions;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Group\Group;

/**
 * Client-area actions per group. Every action is one real User API call; nothing is emulated.
 * Read-only actions (view) return data to display; write actions return the API answer.
 */
final class ServiceActions
{
    /** key => [label en, label vi, HTTP method, path ("{id}" = service id, "{vm}" = VM id), write?] */
    public const DEFINITIONS = [
        'vms' => ['Virtual machines', 'Máy ảo', 'GET', 'service/{id}/vms', false],
        'vm_start' => ['Start VM', 'Bật máy ảo', 'POST', 'service/{id}/vms/{vm}/start', true],
        'vm_stop' => ['Stop VM', 'Tắt máy ảo', 'POST', 'service/{id}/vms/{vm}/stop', true],
        'vm_reboot' => ['Reboot VM', 'Khởi động lại máy ảo', 'POST', 'service/{id}/vms/{vm}/reboot', true],
        'power_status' => ['Power status', 'Trạng thái nguồn', 'GET', 'service/{id}/status', false],
        'power_on' => ['Power on', 'Bật nguồn', 'POST', 'service/{id}/poweron', true],
        'power_off' => ['Power off', 'Tắt nguồn', 'POST', 'service/{id}/poweroff', true],
        'reboot' => ['Reboot', 'Khởi động lại', 'POST', 'service/{id}/reboot', true],
        's3_info' => ['S3 connection', 'Kết nối S3', 'GET', 'service/{id}/s3', false],
        's3_usage' => ['S3 usage', 'Dung lượng S3', 'GET', 'service/{id}/s3/usage', false],
        'ips' => ['IP addresses', 'Địa chỉ IP', 'GET', 'service/{id}/ip', false],
        'rdns' => ['Reverse DNS', 'DNS ngược', 'GET', 'service/{id}/rdns', false],
        'details' => ['Service details', 'Chi tiết dịch vụ', 'GET', 'service/{id}', false],
        'dns_zones' => ['DNS zones', 'Vùng DNS', 'GET', 'service/{id}/dns', false],
        'license_details' => ['License details', 'Chi tiết bản quyền', 'GET', 'service/{id}/licensing/details', false],
        'instance' => ['Instance', 'Phiên bản dịch vụ', 'GET', 'service/{id}/instance', false],
        'instance_restart' => ['Restart', 'Khởi động lại', 'POST', 'service/{id}/instance/restart', true],
        'instance_sync' => ['Synchronize', 'Đồng bộ', 'POST', 'service/{id}/instance/sync', true],
    ];

    public function __construct(private readonly Api $api, private readonly Group $group)
    {
    }

    /** @return array<string, array{label_en: string, label_vi: string, write: bool, needs_vm: bool}> */
    public function available(): array
    {
        $out = [];
        foreach ($this->group->actions as $key) {
            $d = self::DEFINITIONS[$key];
            $out[$key] = ['label_en' => $d[0], 'label_vi' => $d[1], 'write' => $d[4], 'needs_vm' => str_contains($d[3], '{vm}')];
        }

        return $out;
    }

    /** @return array<mixed> */
    public function run(string $key, int $serviceId, ?string $vmId = null): array
    {
        if (!in_array($key, $this->group->actions, true)) {
            throw new ResellerException('Action "' . $key . '" is not available for ' . $this->group->titleEn . '.');
        }
        [, , $method, $path] = self::DEFINITIONS[$key];
        if (str_contains($path, '{vm}')) {
            if ($vmId === null || $vmId === '' || !preg_match('/^[A-Za-z0-9_.:-]+$/', $vmId)) {
                throw new ResellerException('A valid VM id is required for this action.');
            }
            $path = str_replace('{vm}', rawurlencode($vmId), $path);
        }
        $path = str_replace('{id}', (string) $serviceId, $path);

        return $this->api->call($method, $path, $method === 'GET' ? null : []);
    }
}
