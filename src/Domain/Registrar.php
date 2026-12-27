<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Domain;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Provisioning\InvoicePayer;
use HiTechCloud\Reseller\Provisioning\OrderResult;

/**
 * Domain operations of the User API for registrar-style billing modules.
 * The upstream domain id is resolved by name (GET /domain/name/{name}) when not known.
 */
class Registrar
{
    /** @var array<string, int> */
    private array $ids = [];

    public function __construct(private readonly Api $api)
    {
    }

    /** @return array{available: bool, premium: bool, periods: list<array<string, mixed>>, tld_id: ?int} */
    public function lookup(string $domain): array
    {
        $data = $this->api->post('domain/lookup', ['name' => strtolower(trim($domain))]);
        $periods = array_values(array_filter((array) ($data['periods'] ?? []), 'is_array'));
        $tldId = null;
        foreach ($periods as $p) {
            if (isset($p['id']) && (int) $p['id'] > 0) {
                $tldId = (int) $p['id'];
                break;
            }
        }

        return [
            'available' => !empty($data['available']),
            'premium' => !empty($data['premium']),
            'periods' => $periods,
            'tld_id' => $tldId,
        ];
    }

    /**
     * @param list<string> $nameservers
     * @param array<string, mixed> $extra additional TLD data (API "data" field)
     * @param array<string, int> $contacts registrant/admin/tech/billing contact ids on my.hitechcloud.vn
     */
    public function register(string $domain, int $years, array $nameservers = [], array $extra = [], array $contacts = []): OrderResult
    {
        return $this->order('register', $domain, $years, $nameservers, $extra, $contacts, null);
    }

    /**
     * @param list<string> $nameservers
     * @param array<string, mixed> $extra
     * @param array<string, int> $contacts
     */
    public function transfer(string $domain, int $years, string $eppCode, array $nameservers = [], array $extra = [], array $contacts = []): OrderResult
    {
        return $this->order('transfer', $domain, $years, $nameservers, $extra, $contacts, $eppCode);
    }

    public function renew(string $domain, int $years): OrderResult
    {
        $body = ['years' => (string) max(1, $years)];
        if ($this->api->config()->payMethod !== null) {
            $body['pay_method'] = $this->api->config()->payMethod;
        }
        $raw = $this->api->post('domain/' . $this->idFor($domain) . '/renew', $body);

        return $this->pay(OrderResult::fromResponse($raw));
    }

    /** @return array<mixed> */
    public function details(string $domain): array
    {
        $data = $this->api->get('domain/' . $this->idFor($domain));

        return (array) ($data['details'] ?? $data);
    }

    /** @return list<string> */
    public function getNameservers(string $domain): array
    {
        $data = $this->api->get('domain/' . $this->idFor($domain) . '/ns');
        $ns = $data['nameservers'] ?? $data['ns'] ?? [];

        return array_values(array_filter(array_map('strval', (array) $ns), static fn (string $v): bool => $v !== ''));
    }

    /** @param list<string> $nameservers */
    public function setNameservers(string $domain, array $nameservers): void
    {
        $ns = array_values(array_filter(array_map('trim', $nameservers), static fn (string $v): bool => $v !== ''));
        if (count($ns) < 2) {
            throw new ResellerException('At least two nameservers are required.');
        }
        $this->api->put('domain/' . $this->idFor($domain) . '/ns', ['nameservers' => $ns]);
    }

    public function getEppCode(string $domain): string
    {
        $data = $this->api->get('domain/' . $this->idFor($domain) . '/epp');
        $code = (string) ($data['epp_code'] ?? $data['epp'] ?? '');
        if ($code === '') {
            throw new ResellerException('The registry did not return an EPP code for ' . $domain . '.');
        }

        return $code;
    }

    public function getLock(string $domain): bool
    {
        $data = $this->api->get('domain/' . $this->idFor($domain) . '/reglock');

        return !empty($data['reglock'] ?? $data['lock'] ?? $data['switch'] ?? false);
    }

    public function setLock(string $domain, bool $locked): void
    {
        $this->api->put('domain/' . $this->idFor($domain) . '/reglock', ['switch' => $locked]);
    }

    public function setIdProtection(string $domain, bool $enabled): void
    {
        $this->api->put('domain/' . $this->idFor($domain) . '/idprotection', ['switch' => $enabled]);
    }

    /** @return array<mixed> */
    public function getContacts(string $domain): array
    {
        return $this->api->get('domain/' . $this->idFor($domain) . '/contact');
    }

    /** @param array<string, mixed> $contactInfo */
    public function setContacts(string $domain, array $contactInfo): void
    {
        $this->api->put('domain/' . $this->idFor($domain) . '/contact', ['contact_info' => $contactInfo]);
    }

    public function setAutoRenew(string $domain, bool $enabled): void
    {
        $this->api->put('domain/' . $this->idFor($domain) . '/autorenew', ['autorenew' => $enabled]);
    }

    /** @return array<mixed> */
    public function sync(string $domain): array
    {
        return $this->api->post('domain/' . $this->idFor($domain) . '/sync');
    }

    /** @return array<mixed> */
    public function dnsRecords(string $domain): array
    {
        return $this->api->get('domain/' . $this->idFor($domain) . '/dns');
    }

    /** @param array{name: string, type: string, content: string, priority?: string|int, ttl?: int} $record */
    public function addDnsRecord(string $domain, array $record): void
    {
        $this->api->post('domain/' . $this->idFor($domain) . '/dns', $record);
    }

    public function deleteDnsRecord(string $domain, int $index): void
    {
        $this->api->delete('domain/' . $this->idFor($domain) . '/dns/' . $index);
    }

    /**
     * TLDs and prices (GET /domain/order).
     *
     * @return list<array<string, mixed>>
     */
    public function tlds(): array
    {
        $data = $this->api->get('domain/order');

        return array_values(array_filter((array) ($data['tlds'] ?? []), 'is_array'));
    }

    public function idFor(string $domain): int
    {
        $name = strtolower(trim($domain));
        if (isset($this->ids[$name])) {
            return $this->ids[$name];
        }
        $data = $this->api->get('domain/name/' . rawurlencode($name));
        $id = self::findId($data, $name);
        // Fall back to the paged domain list (covers OTE sandbox domains and older API answers).
        for ($page = 0; $id === null && $page < 50; $page++) {
            $list = $this->api->get('domain', ['page' => $page, 'perpage' => 100]);
            $id = self::findId($list, $name);
            $total = (int) ($list['page']['total'] ?? 0);
            if (($list['domains'] ?? []) === [] || $page + 1 >= max(1, $total)) {
                break;
            }
        }
        if ($id === null) {
            throw new ResellerException('Domain ' . $name . ' is not in the reseller account on my.hitechcloud.vn.');
        }

        return $this->ids[$name] = $id;
    }

    /**
     * Create a contact on my.hitechcloud.vn (POST /contact) to use as registrant/admin/tech/billing.
     *
     * @param array<string, string|null> $contact firstname, lastname, companyname, email, phonenumber, country, state, city, address1, postcode
     */
    public function createContact(array $contact): int
    {
        $allowed = ['type', 'companyname', 'taxid', 'lastname', 'firstname', 'nationalid', 'email', 'phonenumber', 'country', 'state', 'city', 'address1', 'postcode'];
        $body = array_filter(array_intersect_key($contact, array_flip($allowed)), static fn ($v): bool => $v !== null && $v !== '');
        $data = $this->api->post('contact', $body);
        $id = (int) ($data['contact_id'] ?? $data['id'] ?? 0);
        if ($id <= 0) {
            throw new ResellerException('my.hitechcloud.vn did not return a contact id.');
        }

        return $id;
    }

    /** @param array<mixed> $data */
    private static function findId(array $data, string $name): ?int
    {
        $candidates = [];
        foreach (['details', 'domain'] as $k) {
            if (isset($data[$k]) && is_array($data[$k])) {
                $candidates[] = $data[$k];
            }
        }
        foreach ((array) ($data['domains'] ?? []) as $d) {
            if (is_array($d)) {
                $candidates[] = $d;
            }
        }
        foreach ($candidates as $c) {
            $cname = strtolower((string) ($c['name'] ?? $c['domain'] ?? $name));
            if ($cname === $name && (int) ($c['id'] ?? 0) > 0) {
                return (int) $c['id'];
            }
        }

        return null;
    }

    /**
     * @param list<string> $nameservers
     * @param array<string, mixed> $extra
     * @param array<string, int> $contacts
     */
    private function order(string $action, string $domain, int $years, array $nameservers, array $extra, array $contacts, ?string $epp): OrderResult
    {
        $name = strtolower(trim($domain));
        $info = $this->lookup($name);
        if ($action === 'register' && !$info['available']) {
            throw new ResellerException('Domain ' . $name . ' is not available for registration.');
        }
        if ($info['tld_id'] === null) {
            throw new ResellerException('The TLD of ' . $name . ' is not sold by HiTechCloud.');
        }
        $body = ['name' => $name, 'years' => (string) max(1, $years), 'action' => $action, 'tld_id' => (string) $info['tld_id']];
        if ($this->api->config()->payMethod !== null) {
            $body['pay_method'] = $this->api->config()->payMethod;
        }
        $ns = array_values(array_filter(array_map('trim', $nameservers), static fn (string $v): bool => $v !== ''));
        if (count($ns) >= 2) {
            $body['nameservers'] = array_slice($ns, 0, 4);
        }
        foreach (['registrant', 'admin', 'tech', 'billing'] as $role) {
            if (!empty($contacts[$role])) {
                $body[$role] = (int) $contacts[$role];
            }
        }
        if ($extra !== []) {
            $body['data'] = $extra;
        }
        if ($epp !== null && $epp !== '') {
            $body['epp'] = $epp;
        }

        return $this->pay(OrderResult::fromResponse($this->api->post('domain/order', $body)));
    }

    private function pay(OrderResult $result): OrderResult
    {
        return (new InvoicePayer($this->api))->pay($result);
    }
}
