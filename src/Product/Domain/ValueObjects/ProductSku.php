<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\ValueObjects;

use Catalog\Product\Domain\Exceptions\InvalidProductSkuException;
use Catalog\Shared\Domain\ValueObjects\StringValueObject;

final readonly class ProductSku extends StringValueObject
{
    public function __construct(string $productSku)
    {
        parent::__construct($productSku);
        $this->validateSku($productSku);
    }

    private function validateSku(string $productSku): void
    {
        if (trim($productSku) === '') {
            throw new InvalidProductSkuException("Invalid product sku, can't be empty.");
        }
    }
}
