<?php

declare(strict_types=1);

namespace App\Tests\Category\Domain;

use Catalog\Category\Domain\Exceptions\InvalidCategoryCreatedAtException;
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

    public function testRejectsFutureDates(): void
    {
        $this->expectException(InvalidCategoryCreatedAtException::class);
        $this->expectExceptionMessage(InvalidCategoryCreatedAtException::MESSAGE);

        new CategoryCreatedAt(new \DateTimeImmutable('+1 day'));
    }
}

