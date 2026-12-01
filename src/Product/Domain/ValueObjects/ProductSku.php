<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\ValueObjects;

use Catalog\Product\Domain\Exceptions\InvalidProductSkuException;

final readonly class ProductSku
{
    public function __construct(private string $productSku)
    {
        $this->validateSku($productSku);
    }

    public function value(): string
    {
        return $this->productSku;
    }

    private function validateSku(string $productSku): void
    {
        if (trim($productSku) === '') {
            throw new InvalidProductSkuException("Invalid product sku, can't be empty.");
        }
    }
}
