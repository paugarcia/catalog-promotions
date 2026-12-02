<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Persistence\Memory;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Category\Infrastructure\Persistence\Memory\CategoryInMemoryRepository;
use PHPUnit\Framework\TestCase;

final class CategoryInMemoryRepositoryTest extends TestCase
{
    public function testSavesAndFindsCategoryByIdAndReference(): void
    {
        $repository = new CategoryInMemoryRepository();
        $category = Category::create(
            new CategoryId('30000000-0000-4000-8000-000000000004'),
            new CategoryName('Garden'),
            new CategoryReference('garden'),
            new CategoryActive(false),
        );

        $repository->save($category);

        self::assertSame($category, $repository->getById($category->categoryId()));
        self::assertSame($category, $repository->getByReference($category->categoryReference()));
    }
}
