<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use HiTechCloud\Reseller\Actions\ServiceActions;
use HiTechCloud\Reseller\Config;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Group\GroupRegistry;
use PHPUnit\Framework\TestCase;

final class ConfigActionsTest extends TestCase
{
    public function testConfigEnvironments(): void
    {
        self::assertSame(Config::OTE_URL, Config::fromArray(['token' => 't', 'ote' => 'on'])->resolvedBaseUrl());
        self::assertSame(Config::PRODUCTION_URL, Config::fromArray(['token' => 't'])->resolvedBaseUrl());
        $this->expectException(ResellerException::class);
        Config::fromArray([]);
    }

    public function testActionRunsRealEndpoint(): void
    {
        $m = new MockApi([[200, ['success' => true]]]);
        (new ServiceActions($m->api, GroupRegistry::get('cloudserver')))->run('vm_reboot', 5, '901');
        self::assertSame(['POST /service/5/vms/901/reboot'], $m->calls());
    }

    public function testActionOfOtherGroupIsRejected(): void
    {
        $m = new MockApi([]);
        $this->expectException(ResellerException::class);
        (new ServiceActions($m->api, GroupRegistry::get('storage')))->run('vm_reboot', 5, '901');
    }

    public function testVmIdIsValidated(): void
    {
        $m = new MockApi([]);
        $this->expectException(ResellerException::class);
        (new ServiceActions($m->api, GroupRegistry::get('cloudserver')))->run('vm_start', 5, '../x');
    }
}
