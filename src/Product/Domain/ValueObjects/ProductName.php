<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\ValueObjects;

use Catalog\Product\Domain\Exceptions\InvalidProductNameException;
use Catalog\Shared\Domain\ValueObjects\StringValueObject;

final readonly class ProductName extends StringValueObject
{
    public function __construct(string $name)
    {
        parent::__construct($name);
        $this->validateName($name);
    }

    private function validateName(string $name): void
    {
        if (trim($name) === '') {
            throw new InvalidProductNameException("Invalid product name, can't be empty.");
        }
    }
}
