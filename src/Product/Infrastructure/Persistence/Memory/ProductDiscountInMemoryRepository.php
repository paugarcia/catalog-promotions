<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Memory;

use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Category\Domain\ValueObjects\CategoryId;

final class ProductDiscountInMemoryRepository implements ProductDiscountRepository
{
    /** @var list<array{percentage: int, sku: string|null, categoryId: string|null}> */
    private array $productDiscounts = [
        [
            'percentage' => 30,
            'sku' => null,
            'categoryId' => '20000000-0000-4000-8000-000000000001',
        ],
        [
            'percentage' => 15,
            'sku' => '000003',
            'categoryId' => null,
        ],
    ];

    /** @return list<ProductDiscount> */
    public function getAll(): array
    {
        $discountList = [];

        if (!empty($this->productDiscounts)) {
            foreach ($this->productDiscounts as $discount) {
                $discountList[] = ProductDiscount::create(
                    new DiscountPercentage($discount['percentage']),
                    $discount['sku'] !== null ? new ProductSku($discount['sku']) : null,
                    $discount['categoryId'] !== null ? new CategoryId($discount['categoryId']) : null
                );
            }
        }

        return $discountList;
    }

    public function save(ProductDiscount $productDiscount): void
    {
        $this->productDiscounts[] = [
            'percentage' => $productDiscount->discountPercentage()->value(),
            'sku' => $productDiscount->productSku() !== null ? $productDiscount->productSku()->value() : null,
            'categoryId' => $productDiscount->categoryId()?->value(),
        ];
    }
}
