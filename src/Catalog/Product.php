<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Catalog;

/** An upstream product with cost and selling prices per billing cycle. */
final class Product
{
    /**
     * @param array<string, array{cost: float, setup_cost: float, price: float, setup: float}> $pricing keyed by cycle code
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $description,
        public readonly int $categoryId,
        public readonly string $categorySlug,
        public readonly string $categoryName,
        public readonly string $payType,
        public readonly array $pricing,
        public readonly bool $outOfStock,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'category_id' => $this->categoryId,
            'category_slug' => $this->categorySlug,
            'category_name' => $this->categoryName,
            'paytype' => $this->payType,
            'pricing' => $this->pricing,
            'out_of_stock' => $this->outOfStock,
        ];
    }
}
