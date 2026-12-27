<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Tests;

use HiTechCloud\Reseller\Catalog\Catalog;
use HiTechCloud\Reseller\Catalog\Cycle;
use HiTechCloud\Reseller\Catalog\Markup;
use HiTechCloud\Reseller\Exception\ResellerException;
use HiTechCloud\Reseller\Group\GroupRegistry;
use PHPUnit\Framework\TestCase;

final class CatalogTest extends TestCase
{
    public function testFiltersCategoriesOfGroupAndAppliesMarkup(): void
    {
        $m = new MockApi([
            [200, ['categories' => [
                ['id' => 37, 'slug' => 'ten-mien', 'name' => 'Tên miền'],
                ['id' => 51, 'slug' => 'cloud-service', 'name' => 'Cloud Service', 'subcategories' => [
                    ['id' => 162, 'slug' => 'cloud-server-2026', 'name' => 'Cloud Server 2026'],
                ]],
            ]]],
            [200, ['products' => [['id' => 3028, 'name' => 'CLF-01', 'description' => 'CPU: 6 vCore<br />RAM: 10 GB', 'paytype' => 'Regular',
                'periods' => [['value' => 'm', 'price' => '529200', 'setup' => 0], ['value' => 'a', 'price' => '5842368', 'setup' => 0]]]]]],
        ]);
        $products = (new Catalog($m->api))->products(GroupRegistry::get('cloudserver'), new Markup(1.2, 0, '1000'));
        self::assertSame(['GET /category', 'GET /category/162/product'], $m->calls());
        self::assertCount(1, $products);
        self::assertSame(3028, $products[0]->id);
        self::assertSame(529200.0, $products[0]->pricing['m']['cost']);
        self::assertSame(636000.0, $products[0]->pricing['m']['price']);
        self::assertSame("CPU: 6 vCore\nRAM: 10 GB", $products[0]->description);
    }

    public function testMarkupRounding(): void
    {
        self::assertSame(120.0, (new Markup(1.2))->apply(100));
        self::assertSame(110.55, (new Markup(1.0, 10.55, 'none'))->apply(100));
        self::assertSame(2000.0, (new Markup(1.0, 0, '1000'))->apply(1001));
        self::assertSame(0.0, (new Markup(2.0, 5))->apply(0));
        $this->expectException(ResellerException::class);
        new Markup(0);
    }

    public function testCycle(): void
    {
        self::assertSame(12, Cycle::months('a'));
        self::assertSame('q', Cycle::fromMonths(3));
        self::assertSame('a', Cycle::normalize('Annually'));
        self::assertNull(Cycle::normalize('fortnightly'));
    }

    public function testEveryGroupHasCategories(): void
    {
        foreach (GroupRegistry::all() as $key => $group) {
            self::assertNotEmpty($group->categorySlugs, $key);
        }
        self::assertCount(10, GroupRegistry::all());
    }
}
