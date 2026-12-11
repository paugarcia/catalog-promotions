<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Exceptions;

final class InvalidProductSkuException extends \DomainException
{
    public const string MESSAGE = "Invalid product sku, can't be empty.";

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
