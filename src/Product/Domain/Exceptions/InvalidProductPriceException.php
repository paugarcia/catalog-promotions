<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Exceptions;

final class InvalidProductPriceException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'Invalid price (%s), must be greater than 0.';

    public function __construct(int $price)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $price));
    }
}
