<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Exceptions;

final class InvalidProductDiscountException extends \DomainException
{
    public const string MESSAGE = 'ProductDiscount not created - Invalid sku and category';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
