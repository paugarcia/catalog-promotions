<?php

declare(strict_types=1);

namespace Catalog\Shared\Domain\ValueObjects;

abstract readonly class FloatValueObject
{
    public function __construct(private float $value)
    {
    }

    public function value(): float
    {
        return $this->value;
    }
}
