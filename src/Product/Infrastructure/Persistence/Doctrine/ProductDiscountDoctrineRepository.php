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

    /** @return list<ProductDiscount> */
    public function getAll(): array
    {
        $discounts = [];

        foreach ($this->connection->fetchAllAssociative('SELECT * FROM product_discounts ORDER BY id') as $discountData) {
            $percentage = $discountData['percentage'] ?? null;
            $productSku = $discountData['sku'] ?? null;
            $productCategory = $discountData['category'] ?? null;

            if (
                (!is_int($percentage) && (!is_string($percentage) || !ctype_digit($percentage)))
                || ($productSku !== null && !is_string($productSku))
                || ($productCategory !== null && !is_string($productCategory))
            ) {
                throw new \UnexpectedValueException('The product discount row has an invalid shape.');
            }

            $discounts[] = ProductDiscount::create(
                new DiscountPercentage((int) $percentage),
                $productSku !== null ? new ProductSku($productSku) : null,
                $productCategory !== null ? new ProductCategory($productCategory) : null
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
