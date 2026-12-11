<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Exceptions;

final class InvalidProductNameException extends \DomainException
{
    public const string MESSAGE = "Invalid product name, can't be empty.";

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
