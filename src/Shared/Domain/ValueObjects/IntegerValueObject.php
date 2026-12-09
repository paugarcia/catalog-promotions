<?php

declare(strict_types=1);

namespace Catalog\Shared\Domain\ValueObjects;

abstract readonly class IntegerValueObject
{
    public function __construct(private int $value)
    {
    }

    public function value(): int
    {
        return $this->value;
    }
}
