<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\ValueObjects;

use Catalog\Category\Domain\Exceptions\InvalidCategoryCreatedAtException;
use Catalog\Shared\Domain\ValueObjects\DateTimeValueObject;

final readonly class CategoryCreatedAt extends DateTimeValueObject
{
    public function __construct(\DateTimeInterface $value)
    {
        parent::__construct($value);

        if ($this->value() > new \DateTimeImmutable('now', new \DateTimeZone('UTC'))) {
            throw new InvalidCategoryCreatedAtException();
        }
    }

    public static function now(): self
    {
        return new self(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }
}

