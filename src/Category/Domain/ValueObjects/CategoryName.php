<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\ValueObjects;

use Catalog\Category\Domain\Exceptions\InvalidCategoryNameException;

final readonly class CategoryName
{
    public function __construct(private string $name)
    {
        if (trim($name) === '') {
            throw new InvalidCategoryNameException();
        }
    }

    public function value(): string
    {
        return $this->name;
    }
}
