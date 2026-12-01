<?php

declare(strict_types=1);

namespace Catalog\Product\Domain;

use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;

final class Product
{
    public function __construct(
        private readonly ProductId $productId,
        private readonly ProductSku $productSku,
        private readonly ProductName $productName,
        private readonly ProductCategory $productCategory,
        private readonly ProductPrice $productPrice
    ) {
    }

    public static function create(
        ProductId $productId,
        ProductSku $productSku,
        ProductName $productName,
        ProductCategory $productCategory,
        ProductPrice $productPrice
    ): self {
        return new self($productId, $productSku, $productName, $productCategory, $productPrice);
    }

    public function productId(): ProductId
    {
        return $this->productId;
    }

    public function productSku(): ProductSku
    {
        return $this->productSku;
    }

    public function productName(): ProductName
    {
        return $this->productName;
    }

    public function productCategory(): ProductCategory
    {
        return $this->productCategory;
    }

    public function productPrice(): ProductPrice
    {
        return $this->productPrice;
    }

    public function equals(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /**
     * @return array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     category: string,
     *     price: int
     * }
     */
    public function toArray(): array
    {
        return [
            'productId' => $this->productId->value(),
            'sku' => $this->productSku->value(),
            'name' => $this->productName->value(),
            'category' => $this->productCategory->value(),
            'price' => $this->productPrice->value()
        ];
    }
}
