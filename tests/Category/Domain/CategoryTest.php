<?php

declare(strict_types=1);

namespace App\Tests\Category\Domain;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\InvalidCategoryNameException;
use Catalog\Category\Domain\Exceptions\InvalidCategoryReferenceException;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use PHPUnit\Framework\TestCase;

final class CategoryTest extends TestCase
{
    public function testCreatesCategoryWithAllAttributes(): void
    {
        $category = Category::create(
            new CategoryId('10000000-0000-4000-8000-000000000001'),
            new CategoryName('Footwear'),
            new CategoryReference('footwear'),
            new CategoryActive(false),
        );

        self::assertSame([
            'id' => '10000000-0000-4000-8000-000000000001',
            'name' => 'Footwear',
            'reference' => 'footwear',
            'active' => false,
        ], $category->toArray());
    }

    public function testReportsWhetherCategoryIsActive(): void
    {
        foreach ([true, false] as $active) {
            $category = Category::create(
                new CategoryId('10000000-0000-4000-8000-000000000001'),
                new CategoryName('Footwear'),
                new CategoryReference('footwear'),
                new CategoryActive($active),
            );

            self::assertSame($active, $category->isActive());
        }
    }

    public function testRejectsInvalidCategoryId(): void
    {
        $this->expectException(InvalidUuidException::class);

        new CategoryId('invalid');
    }

    public function testRejectsEmptyName(): void
    {
        $this->expectException(InvalidCategoryNameException::class);
        $this->expectExceptionMessage(InvalidCategoryNameException::MESSAGE);

        new CategoryName('  ');
    }

    public function testRejectsEmptyReference(): void
    {
        $this->expectException(InvalidCategoryReferenceException::class);
        $this->expectExceptionMessage(sprintf(
            InvalidCategoryReferenceException::MESSAGE_TEMPLATE,
            InvalidCategoryReferenceException::EMPTY_REASON
        ));

        new CategoryReference('');
    }

    public function testRejectsOversizedReference(): void
    {
        $this->expectException(InvalidCategoryReferenceException::class);
        $this->expectExceptionMessage(sprintf(
            InvalidCategoryReferenceException::MESSAGE_TEMPLATE,
            InvalidCategoryReferenceException::TOO_LONG_REASON
        ));

        new CategoryReference(str_repeat('a', 701));
    }

    public function testRejectsInvalidUtf8Reference(): void
    {
        $this->expectException(InvalidCategoryReferenceException::class);
        $this->expectExceptionMessage(sprintf(
            InvalidCategoryReferenceException::MESSAGE_TEMPLATE,
            InvalidCategoryReferenceException::INVALID_UTF8_REASON
        ));

        new CategoryReference("\xB1");
    }
}
