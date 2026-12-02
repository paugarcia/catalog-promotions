<?php

declare(strict_types=1);

namespace Catalog\Product\Domain;

use Catalog\Product\Domain\Exceptions\InvalidProductDiscountException;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Category\Domain\ValueObjects\CategoryId;

final class ProductDiscount
{
    public function __construct(
        private readonly DiscountPercentage $discountPercentage,
        private readonly ?ProductSku $productSku,
        private readonly ?CategoryId $categoryId
    ) {
        $this->validateParams();
    }

    public static function create(
        DiscountPercentage $discountPercentage,
        ?ProductSku $productSku,
        ?CategoryId $categoryId
    ): self {
        return new self($discountPercentage, $productSku, $categoryId);
    }

    public function productSku(): ?ProductSku
    {
        return $this->productSku;
    }

    public function discountPercentage(): DiscountPercentage
    {
        return $this->discountPercentage;
    }

    public function categoryId(): ?CategoryId
    {
        return $this->categoryId;
    }

    /**
     * @return array{percentage: int, sku: string|null, categoryId: string|null}
     */
    public function toArray(): array
    {
        return [
            'percentage' => $this->discountPercentage()->value(),
            'sku' => $this->productSku?->value(),
            'categoryId' => $this->categoryId?->value(),
        ];
    }

    private function validateParams(): void
    {
        if ($this->productSku === null && $this->categoryId === null) {
            throw new InvalidProductDiscountException(
                sprintf("ProductDiscount not created - Invalid sku and category")
            );
        }
    }
}
