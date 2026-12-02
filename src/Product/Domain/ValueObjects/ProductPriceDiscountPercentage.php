<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\ValueObjects;

use Catalog\Product\Domain\Exceptions\InvalidProductPriceDiscountPercentageException;
use Catalog\Shared\Domain\ValueObjects\StringValueObject;

final readonly class ProductPriceDiscountPercentage extends StringValueObject
{
    public function __construct(string $productPriceDiscountPercentage)
    {
        parent::__construct($productPriceDiscountPercentage);
        $this->validateFormat($productPriceDiscountPercentage);
    }

    private function validateFormat(string $productPriceDiscountPercentage): void
    {
        if (substr($productPriceDiscountPercentage, -1) !== '%') {
            throw new InvalidProductPriceDiscountPercentageException(
                "Invalid format in ProductPriceDiscountPercentage, must end with '%'"
            );
        }
    }
}
