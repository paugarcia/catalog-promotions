<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\ValueObjects;

final readonly class CategoryActive
{
    public function __construct(private bool $active)
    {
    }

    public function value(): bool
    {
        return $this->active;
    }
}
