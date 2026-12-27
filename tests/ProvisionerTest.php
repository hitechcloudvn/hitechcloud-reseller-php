<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use HiTechCloud\Reseller\Exception\ApiException;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Exception\UnsupportedOperationException;
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\Provisioner;
use PHPUnit\Framework\TestCase;

final class ProvisionerTest extends TestCase
{
    public function testCreateOrdersAndPaysFromCredit(): void
    {
        $m = new MockApi([
            [200, ['order_num' => 716894301, 'invoice_id' => 700000107, 'items' => [['type' => 'Hosting', 'id' => 700000106, 'product_id' => 3028, 'status' => 'Pending']]]],
            [200, ['success' => true, 'invoice_id' => 700000107]],
        ]);
        $p = new Provisioner($m->api, GroupRegistry::get('cloudserver'));
        $r = $p->create(3028, 'm', 'vm.example.com', ['3656' => ['21223' => 1]]);
        self::assertSame(700000106, $r->firstItemId());
        self::assertTrue($r->invoicePaid);
        self::assertSame(['POST /order/3028', 'POST /invoice/700000107/credit'], $m->calls());
        self::assertSame(['cycle' => 'm', 'domain' => 'vm.example.com', 'custom' => ['3656' => ['21223' => 1]], 'pay_method' => 161], $m->body(0));
    }

    public function testUnpaidInvoiceIsReportedNotHidden(): void
    {
        $m = new MockApi([
            [200, ['order_num' => 1, 'invoice_id' => 9, 'items' => [['id' => 5]]]],
            [200, ['error' => ['not_enough_credit']]],
        ]);
        $r = (new Provisioner($m->api, GroupRegistry::get('storage')))->create(10, 'm');
        self::assertFalse($r->invoicePaid);
        self::assertStringContainsString('not_enough_credit', (string) $r->paymentNote);
    }

    public function testCreateWithoutServiceIdFails(): void
    {
        $m = new MockApi([[200, ['order_num' => 1, 'invoice_id' => 9, 'items' => []]]]);
        $this->expectException(ResellerException::class);
        (new Provisioner($m->api, GroupRegistry::get('storage')))->create(10, 'm');
    }

    public function testErrorBodyWith200IsAnError(): void
    {
        $m = new MockApi([[200, ['error' => ['invalid_cycle']]]]);
        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('invalid_cycle');
        (new Provisioner($m->api, GroupRegistry::get('cloudserver')))->create(10, 'x');
    }

    public function testSuspendComputeSuspendsEveryVm(): void
    {
        $m = new MockApi([
            [200, ['vms' => [['id' => '11'], ['id' => '12']]]],
            [200, ['success' => true]],
            [200, ['success' => true]],
        ]);
        $msg = (new Provisioner($m->api, GroupRegistry::get('cloudserver')))->suspend(55);
        self::assertSame(['GET /service/55/vms', 'POST /service/55/vms/11/suspend', 'POST /service/55/vms/12/suspend'], $m->calls());
        self::assertStringContainsString('11, 12', $msg);
    }

    public function testSuspendDatacenterPowersOff(): void
    {
        $m = new MockApi([[200, ['success' => true]]]);
        (new Provisioner($m->api, GroupRegistry::get('dedicated')))->suspend(7);
        self::assertSame(['POST /service/7/poweroff'], $m->calls());
    }

    public function testSuspendUnsupportedGroupThrowsWithoutCallingApi(): void
    {
        $m = new MockApi([]);
        try {
            (new Provisioner($m->api, GroupRegistry::get('storage')))->suspend(7);
            self::fail('expected exception');
        } catch (UnsupportedOperationException $e) {
            self::assertSame([], $m->calls());
            self::assertStringContainsString('stays billed', $e->getMessage());
        }
    }

    public function testTerminateIsImmediateCancel(): void
    {
        $m = new MockApi([[200, ['success' => true, 'info' => ['cancell_sent']]]]);
        (new Provisioner($m->api, GroupRegistry::get('services')))->terminate(9);
        self::assertSame(['POST /service/9/cancel'], $m->calls());
        self::assertSame('true', $m->body(0)['immediate']);
    }

    public function testRenewPaysInvoice(): void
    {
        $m = new MockApi([[200, ['success' => true, 'invoice_id' => 77]], [200, ['success' => true]]]);
        $r = (new Provisioner($m->api, GroupRegistry::get('services')))->renew(9);
        self::assertTrue($r->invoicePaid);
        self::assertSame(['POST /service/9/renew', 'POST /invoice/77/credit'], $m->calls());
    }

    public function testChangePackageSendsUpgradeRequest(): void
    {
        $m = new MockApi([[200, ['success' => true, 'invoice_id' => 0]]]);
        (new Provisioner($m->api, GroupRegistry::get('cloudserver')))->changePackage(9, 3029, 'm');
        self::assertSame(['send' => true, 'package' => 3029, 'cycle' => 'm'], $m->body(0));
    }

    public function testNoPaymentWhenDisabled(): void
    {
        $m = new MockApi([[200, ['order_num' => 1, 'invoice_id' => 9, 'items' => [['id' => 5]]]]], ['pay_with_credit' => '0', 'pay_method' => '']);
        $r = (new Provisioner($m->api, GroupRegistry::get('storage')))->create(10, 'm');
        self::assertFalse($r->invoicePaid);
        self::assertSame(['POST /order/10'], $m->calls());
        self::assertArrayNotHasKey('pay_method', $m->body(0));
    }
}
