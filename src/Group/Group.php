<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Group;

/**
 * One service group (e.g. "compute"): which product categories of my.hitechcloud.vn it covers,
 * how suspension maps to the API, and which client-area actions exist.
 */
final class Group
{
    /** Suspension strategies. */
    public const SUSPEND_VM = 'vm';             // suspend/unsuspend every VM of the service (real API calls)
    public const SUSPEND_POWER = 'power';       // power off / power on the server (real API calls)
    public const SUSPEND_UNSUPPORTED = 'none';  // no API: modules must fail or use the explicit "local only" mode

    /**
     * @param list<string> $categorySlugs
     * @param list<string> $actions action keys, see Actions\ServiceActions
     */
    public function __construct(
        public readonly string $key,
        public readonly string $titleEn,
        public readonly string $titleVi,
        public readonly array $categorySlugs,
        public readonly string $suspendStrategy,
        public readonly array $actions,
        public readonly bool $isDomain = false,
    ) {
    }

    public function coversCategory(string $slug): bool
    {
        return in_array($slug, $this->categorySlugs, true);
    }
}
