<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\ValueObjects;

use Catalog\Product\Domain\Exceptions\InvalidProductPriceException;
use Catalog\Shared\Domain\ValueObjects\IntegerValueObject;

final readonly class ProductPrice extends IntegerValueObject
{
    public function __construct(int $price)
    {
        parent::__construct($price);
        $this->validateProductPrice($price);
    }

    private function validateProductPrice(int $price): void
    {
        if ($price <= 0) {
            throw new InvalidProductPriceException(
                sprintf("Invalid price (%s), must be greater than 0.", $price)
            );
        }
    }
}
