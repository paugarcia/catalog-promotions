<?php

declare(strict_types=1);

namespace App\Tests\Category\Domain;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\ActiveCategoryCannotBeDeletedException;
use Catalog\Category\Domain\Exceptions\CategoryWithProductsCannotBeDeletedException;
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

    public function testUpdatePreservesIdentityAndChangesCategoryDetails(): void
    {
        $categoryId = new CategoryId('10000000-0000-4000-8000-000000000001');
        $category = Category::create($categoryId, new CategoryName('Footwear'), new CategoryReference('footwear'), new CategoryActive(true));

        $updatedCategory = $category->update(new CategoryName('Shoes'), new CategoryReference('shoes'), new CategoryActive(false));

        self::assertSame($categoryId, $updatedCategory->categoryId());
        self::assertSame($category->createdAt(), $updatedCategory->createdAt());
        self::assertSame('Shoes', $updatedCategory->categoryName()->value());
        self::assertSame('shoes', $updatedCategory->categoryReference()->value());
        self::assertFalse($updatedCategory->isActive());
        self::assertTrue($category->isActive());
    }

    /**
     * @dataProvider deletionCases
     * @param class-string<\DomainException>|null $expectedException
     */
    public function testDeletionRules(bool $active, bool $hasProducts, ?string $expectedException, ?string $expectedMessage): void
    {
        $category = Category::create(
            new CategoryId('10000000-0000-4000-8000-000000000001'),
            new CategoryName('Footwear'),
            new CategoryReference('footwear'),
            new CategoryActive($active),
        );

        if ($expectedException !== null && $expectedMessage !== null) {
            $this->expectException($expectedException);
            $this->expectExceptionMessage($expectedMessage);
        }

        $deletedCategory = $category->delete($hasProducts);
        self::assertNull($expectedMessage);
        self::assertTrue($deletedCategory->isDeleted());
        self::assertFalse($category->isDeleted());
        self::assertSame($category->toArray(), $deletedCategory->toArray());
    }

    /** @return iterable<string, array{bool, bool, class-string<\DomainException>|null, ?string}> */
    public static function deletionCases(): iterable
    {
        yield 'inactive without products' => [false, false, null, null];
        yield 'active' => [true, false, ActiveCategoryCannotBeDeletedException::class, ActiveCategoryCannotBeDeletedException::MESSAGE];
        yield 'with products' => [false, true, CategoryWithProductsCannotBeDeletedException::class, CategoryWithProductsCannotBeDeletedException::MESSAGE];
        yield 'active with products' => [true, true, ActiveCategoryCannotBeDeletedException::class, ActiveCategoryCannotBeDeletedException::MESSAGE];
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
