<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\ValueObjects;

use Catalog\Category\Domain\Exceptions\InvalidCategoryNameException;
use Catalog\Shared\Domain\ValueObjects\StringValueObject;

final readonly class CategoryName extends StringValueObject
{
    public function __construct(string $name)
    {
        parent::__construct($name);

        if (trim($name) === '') {
            throw new InvalidCategoryNameException();
        }
    }
}
