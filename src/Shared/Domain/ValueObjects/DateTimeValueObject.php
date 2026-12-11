<?php

declare(strict_types=1);

namespace Catalog\Shared\Domain\ValueObjects;

readonly class DateTimeValueObject
{
    private \DateTimeImmutable $value;

    public function __construct(\DateTimeInterface $value)
    {
        $this->value = \DateTimeImmutable::createFromInterface($value)->setTimezone(new \DateTimeZone('UTC'));
    }

    public function value(): \DateTimeImmutable
    {
        return $this->value;
    }

    public function toMicrosecondString(): string
    {
        return $this->value->format('Y-m-d H:i:s.u');
    }
}

