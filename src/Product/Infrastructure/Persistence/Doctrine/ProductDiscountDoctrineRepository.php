<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Doctrine;

use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Doctrine\DBAL\Connection;

final readonly class ProductDiscountDoctrineRepository implements ProductDiscountRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function getAll(): array
    {
        $discounts = [];

        foreach ($this->connection->fetchAllAssociative('SELECT * FROM product_discounts ORDER BY id') as $discountData) {
            $discounts[] = ProductDiscount::create(
                new DiscountPercentage((int) $discountData['percentage']),
                $discountData['sku'] !== null ? new ProductSku($discountData['sku']) : null,
                $discountData['category'] !== null ? new ProductCategory($discountData['category']) : null
            );
        }

        return $discounts;
    }

    public function save(ProductDiscount $productDiscount): void
    {
        $this->connection->insert('product_discounts', [
            'percentage' => $productDiscount->discountPercentage()->value(),
            'sku' => $productDiscount->productSku()?->value(),
            'category' => $productDiscount->productCategory()?->value(),
        ]);
    }
}
