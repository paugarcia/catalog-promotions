<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Exceptions;

final class InvalidProductPriceDiscountPercentageException extends \DomainException
{
    public const string MESSAGE = "Invalid format in ProductPriceDiscountPercentage, must end with '%'";

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
