<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain\ValueObjects;

use Catalog\Shared\Domain\ValueObjects\DateTimeValueObject;
use PHPUnit\Framework\TestCase;

final class DateTimeValueObjectTest extends TestCase
{
    public function testItNormalizesAndCopiesMutableDates(): void
    {
        $dateTime = new \DateTime('2026-12-03 12:00:00', new \DateTimeZone('Europe/Madrid'));
        $value = new DateTimeValueObject($dateTime);
        $dateTime->modify('+1 day');

        self::assertSame('2026-12-03T11:00:00+00:00', $value->value()->format(DATE_ATOM));
        self::assertSame('UTC', $value->value()->getTimezone()->getName());
    }

    public function testFormatsUtcWithMicrosecondPrecision(): void
    {
        $dateTime = new \DateTimeImmutable('2026-12-03 12:00:00.123456', new \DateTimeZone('Europe/Madrid'));
        $value = new DateTimeValueObject($dateTime);

        self::assertSame('2026-12-03 11:00:00.123456', $value->toMicrosecondString());
    }
}

