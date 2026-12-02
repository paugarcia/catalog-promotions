<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Doctrine;

use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Doctrine\DBAL\Connection;

final readonly class ProductDiscountDoctrineRepository implements ProductDiscountRepository
{
    public function __construct(private Connection $connection)
    {
    }

    /** @return list<ProductDiscount> */
    public function getAll(): array
    {
        $discounts = [];

        foreach ($this->connection->fetchAllAssociative('SELECT * FROM product_discounts ORDER BY id') as $discountData) {
            $percentage = $discountData['percentage'] ?? null;
            $productSku = $discountData['sku'] ?? null;
            $categoryId = $discountData['category_id'] ?? null;

            if (
                (!is_int($percentage) && (!is_string($percentage) || !ctype_digit($percentage)))
                || ($productSku !== null && !is_string($productSku))
                || ($categoryId !== null && !is_string($categoryId))
            ) {
                throw new \UnexpectedValueException('The product discount row has an invalid shape.');
            }

            $discounts[] = ProductDiscount::create(
                new DiscountPercentage((int) $percentage),
                $productSku !== null ? new ProductSku($productSku) : null,
                $categoryId !== null ? new CategoryId($categoryId) : null
            );
        }

        return $discounts;
    }

    public function save(ProductDiscount $productDiscount): void
    {
        $this->connection->insert('product_discounts', [
            'percentage' => $productDiscount->discountPercentage()->value(),
            'sku' => $productDiscount->productSku()?->value(),
            'category_id' => $productDiscount->categoryId()?->value(),
        ]);
    }
}
