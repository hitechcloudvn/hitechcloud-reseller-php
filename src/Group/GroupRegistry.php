<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Group;

use HiTechCloud\Reseller\Exception\ResellerException;

/**
 * Service groups that the User API can order and manage (same slugs as the WHMCS/HostBill
 * reseller modules). Category slugs live in resources/groups.json. Products sold only through a
 * sales consultation are intentionally absent.
 */
final class GroupRegistry
{
    /** key => [title en, title vi, suspend strategy, client actions, is registrar] */
    private const META = [
        'cloudserver' => ['Cloud Server', 'Cloud Server', Group::SUSPEND_VM, ['vms', 'vm_start', 'vm_stop', 'vm_reboot']],
        'gpu' => ['Cloud GPU', 'Cloud GPU', Group::SUSPEND_VM, ['vms', 'vm_start', 'vm_stop', 'vm_reboot']],
        'dedicated' => ['Dedicated Server & Colocation', 'Máy chủ riêng & Colocation', Group::SUSPEND_POWER, ['power_status', 'power_on', 'power_off', 'reboot']],
        'storage' => ['Storage & Backup', 'Lưu trữ & Sao lưu', Group::SUSPEND_UNSUPPORTED, ['s3_info', 's3_usage']],
        'hostingemail' => ['Hosting & Email', 'Hosting & Email', Group::SUSPEND_UNSUPPORTED, ['details']],
        'ssl' => ['SSL Certificates', 'Chứng chỉ SSL', Group::SUSPEND_UNSUPPORTED, ['details']],
        'dns' => ['DNS Hosting', 'DNS Hosting', Group::SUSPEND_UNSUPPORTED, ['dns_zones']],
        'licenses' => ['Software Licenses', 'Bản quyền phần mềm', Group::SUSPEND_UNSUPPORTED, ['license_details']],
        'services' => ['Managed & Network Services', 'Dịch vụ quản lý & Mạng', Group::SUSPEND_UNSUPPORTED, ['instance', 'instance_restart', 'instance_sync', 'ips']],
        'domains' => ['Domains', 'Tên miền', Group::SUSPEND_UNSUPPORTED, [], true],
    ];

    /** @var array<string, Group>|null */
    private static ?array $groups = null;

    /** @return array<string, Group> */
    public static function all(): array
    {
        if (self::$groups !== null) {
            return self::$groups;
        }
        $file = dirname(__DIR__, 2) . '/resources/groups.json';
        $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $out = [];
        foreach (self::META as $key => $meta) {
            $slugs = [];
            foreach ($data[$key] ?? [] as $entry) {
                foreach ($entry['categories'] as $slug) {
                    $slugs[] = (string) $slug;
                }
            }
            $out[$key] = new Group($key, $meta[0], $meta[1], array_values(array_unique($slugs)), $meta[2], $meta[3], $meta[4] ?? false);
        }

        return self::$groups = $out;
    }

    public static function get(string $key): Group
    {
        $all = self::all();
        if (!isset($all[$key])) {
            throw new ResellerException('Unknown service group: ' . $key);
        }

        return $all[$key];
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::META);
    }

    /** @return list<string> groups sold as products (all except the registrar) */
    public static function productKeys(): array
    {
        return array_values(array_filter(self::keys(), static fn (string $k): bool => !self::get($k)->isDomain));
    }
}
