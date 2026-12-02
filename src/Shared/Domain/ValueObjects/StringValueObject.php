<?php

declare(strict_types=1);

namespace Catalog\Shared\Domain\ValueObjects;

abstract readonly class StringValueObject
{
    public function __construct(private string $value)
    {
    }

    public function value(): string
    {
        return $this->value;
    }
}
