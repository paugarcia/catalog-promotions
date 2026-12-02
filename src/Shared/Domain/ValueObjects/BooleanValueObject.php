<?php

declare(strict_types=1);

namespace Catalog\Shared\Domain\ValueObjects;

abstract readonly class BooleanValueObject
{
    public function __construct(private bool $value)
    {
    }

    public function value(): bool
    {
        return $this->value;
    }
}
