<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\ValueObjects;

use Catalog\Shared\Domain\ValueObjects\BooleanValueObject;

final readonly class CategoryActive extends BooleanValueObject
{
    public function __construct(bool $active)
    {
        parent::__construct($active);
    }
}
