<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\ValueObjects;

use Catalog\Shared\Domain\ValueObjects\DateTimeValueObject;

final readonly class ProductCreatedAt extends DateTimeValueObject
{
    public static function now(): self
    {
        return new self(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }
}
