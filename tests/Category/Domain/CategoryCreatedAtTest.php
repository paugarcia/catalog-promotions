<?php

declare(strict_types=1);

namespace App\Tests\Category\Domain;

use Catalog\Category\Domain\ValueObjects\CategoryCreatedAt;
use PHPUnit\Framework\TestCase;

final class CategoryCreatedAtTest extends TestCase
{
    public function testAcceptsPastAndCurrentDates(): void
    {
        $past = new CategoryCreatedAt(new \DateTimeImmutable('2000-01-01T00:00:00+02:00'));

        self::assertSame('1999-12-31T22:00:00+00:00', $past->value()->format(DATE_ATOM));
        self::assertSame('UTC', CategoryCreatedAt::now()->value()->getTimezone()->getName());
    }

    public function testAcceptsFutureDates(): void
    {
        $futureDate = new \DateTimeImmutable('+1 hour', new \DateTimeZone('UTC'));
        $createdAt = new CategoryCreatedAt($futureDate);

        self::assertEquals($futureDate, $createdAt->value());
    }
}

