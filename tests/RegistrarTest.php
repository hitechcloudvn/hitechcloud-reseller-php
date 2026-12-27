<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use HiTechCloud\Reseller\Domain\Registrar;
use HiTechCloud\Reseller\Exception\ResellerException;
use PHPUnit\Framework\TestCase;

final class RegistrarTest extends TestCase
{
    private const LOOKUP = ['success' => true, 'name' => 'example-shop.vn', 'premium' => false, 'available' => true,
        'periods' => [['id' => '528', 'period' => '1', 'register' => '550000']]];

    public function testRegisterUsesTldIdFromLookup(): void
    {
        $m = new MockApi([
            [200, self::LOOKUP],
            [200, ['order_num' => 1, 'invoice_id' => 3, 'items' => [['type' => 'Domain Register', 'id' => 700000110]]]],
            [200, ['success' => true]],
        ]);
        $r = (new Registrar($m->api))->register('Example-Shop.vn', 1, ['ns1.example.net', 'ns2.example.net']);
        self::assertSame(700000110, $r->firstItemId());
        self::assertSame(['POST /domain/lookup', 'POST /domain/order', 'POST /invoice/3/credit'], $m->calls());
        $body = $m->body(1);
        self::assertSame('528', $body['tld_id']);
        self::assertSame('register', $body['action']);
        self::assertSame('example-shop.vn', $body['name']);
    }

    public function testRegisterUnavailableFails(): void
    {
        $m = new MockApi([[200, ['available' => false] + self::LOOKUP]]);
        $this->expectException(ResellerException::class);
        (new Registrar($m->api))->register('example-shop.vn', 1);
    }

    public function testTransferSendsEpp(): void
    {
        $m = new MockApi([[200, ['available' => false] + self::LOOKUP], [200, ['order_num' => 1, 'items' => [['id' => 2]]]]]);
        (new Registrar($m->api))->transfer('example-shop.vn', 1, 'EPP-123');
        self::assertSame('EPP-123', $m->body(1)['epp']);
        self::assertSame('transfer', $m->body(1)['action']);
    }

    public function testNameserversAndLockResolveIdByName(): void
    {
        $m = new MockApi([
            [200, ['success' => true, 'domains' => [['id' => 42, 'name' => 'example-shop.vn']]]],
            [200, ['success' => true]],
            [200, ['success' => true]],
            [200, ['success' => true, 'epp_code' => 'ABC']],
        ]);
        $r = new Registrar($m->api);
        $r->setNameservers('example-shop.vn', ['ns1.a.net', 'ns2.a.net']);
        $r->setLock('example-shop.vn', true);
        self::assertSame('ABC', $r->getEppCode('example-shop.vn'));
        self::assertSame([
            'GET /domain/name/example-shop.vn', 'PUT /domain/42/ns',
            'PUT /domain/42/reglock',
            'GET /domain/42/epp',
        ], $m->calls());
        self::assertSame(['nameservers' => ['ns1.a.net', 'ns2.a.net']], $m->body(1));
        self::assertSame(['switch' => true], $m->body(2));
    }

    public function testRejectsSingleNameserver(): void
    {
        $m = new MockApi([]);
        $this->expectException(ResellerException::class);
        (new Registrar($m->api))->setNameservers('a.vn', ['ns1.a.net']);
    }

    public function testIdFallsBackToDomainList(): void
    {
        $m = new MockApi([
            [200, ['success' => true, 'domains' => [], 'page' => ['current' => 0, 'total' => 0]]],
            [200, ['success' => true, 'domains' => [['id' => 700000110, 'name' => 'sandbox.vn']]]],
        ]);
        self::assertSame(700000110, (new Registrar($m->api))->idFor('sandbox.vn'));
        self::assertSame(['GET /domain/name/sandbox.vn', 'GET /domain'], $m->calls());
    }

    public function testCreateContact(): void
    {
        $m = new MockApi([[200, ['contact_id' => 700000113]]]);
        self::assertSame(700000113, (new Registrar($m->api))->createContact(['firstname' => 'A', 'lastname' => 'B', 'email' => 'a@example.com', 'password' => 'x']));
        self::assertArrayNotHasKey('password', $m->body(0));
    }
}
