<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Catalog;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Group\Group;

/** Reads categories and products of one group from the User API and applies a markup. */
class Catalog
{
    public function __construct(private readonly Api $api)
    {
    }

    /** @return list<array{id: int, slug: string, name: string}> categories (flattened) that belong to the group */
    public function categories(Group $group): array
    {
        $out = [];
        $walk = function (array $list) use (&$walk, &$out, $group): void {
            foreach ($list as $c) {
                if (!is_array($c)) {
                    continue;
                }
                $slug = (string) ($c['slug'] ?? '');
                if ($slug !== '' && $group->coversCategory($slug)) {
                    $out[] = ['id' => (int) $c['id'], 'slug' => $slug, 'name' => (string) ($c['name'] ?? $slug)];
                }
                $walk((array) ($c['subcategories'] ?? []));
            }
        };
        $walk((array) ($this->api->get('category')['categories'] ?? []));

        return $out;
    }

    /** @return list<Product> */
    public function products(Group $group, Markup $markup): array
    {
        $products = [];
        foreach ($this->categories($group) as $cat) {
            $data = $this->api->get('category/' . $cat['id'] . '/product');
            foreach ((array) ($data['products'] ?? []) as $p) {
                if (is_array($p)) {
                    $products[] = $this->toProduct($p, $cat, $markup);
                }
            }
        }

        return $products;
    }

    /**
     * @param array<string, mixed> $p
     * @param array{id: int, slug: string, name: string} $cat
     */
    private function toProduct(array $p, array $cat, Markup $markup): Product
    {
        $pricing = [];
        foreach ((array) ($p['periods'] ?? []) as $period) {
            if (!is_array($period)) {
                continue;
            }
            $code = (string) ($period['value'] ?? '');
            $cost = (float) ($period['price'] ?? 0);
            $setup = (float) ($period['setup'] ?? 0);
            if ($code === '' || $cost < 0) {
                continue;
            }
            $pricing[$code] = ['cost' => $cost, 'setup_cost' => $setup, 'price' => $markup->apply($cost), 'setup' => $markup->apply($setup)];
        }

        return new Product(
            (int) $p['id'],
            trim((string) ($p['name'] ?? '')),
            trim(strip_tags(str_replace(['<br />', '<br>', '<br/>'], "\n", (string) ($p['description'] ?? '')))),
            $cat['id'],
            $cat['slug'],
            $cat['name'],
            (string) ($p['paytype'] ?? 'Regular'),
            $pricing,
            !empty($p['out_of_stock']),
        );
    }
}
