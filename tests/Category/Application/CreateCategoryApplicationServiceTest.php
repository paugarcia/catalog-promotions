<?php

declare(strict_types=1);

namespace App\Tests\Category\Application;

use Catalog\Category\Application\Commands\CreateCategory\CategoryAlreadyCreatedException;
use Catalog\Category\Application\Commands\CreateCategory\CreateCategoryApplicationService;
use Catalog\Category\Application\Commands\SaveCategory\SaveCategoryApplicationService;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use PHPUnit\Framework\TestCase;

final class CreateCategoryApplicationServiceTest extends TestCase
{
    public function testCreatesNewCategory(): void
    {
        $category = $this->createCategory('Shoes');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::once())->method('getById')->willReturn(null);
        $repository->expects(self::once())->method('getByReference')->willReturn(null);
        $repository->expects(self::once())->method('save')->with($category);

        (new CreateCategoryApplicationService(new SaveCategoryApplicationService($repository), $repository))->create($category);
    }

    public function testReportsIdenticalRetry(): void
    {
        $category = $this->createCategory('Shoes');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::exactly(2))->method('getById')->willReturn($this->createCategory('Shoes'));
        $repository->expects(self::never())->method('save');

        $this->expectException(CategoryAlreadyCreatedException::class);
        (new CreateCategoryApplicationService(new SaveCategoryApplicationService($repository), $repository))->create($category);
    }

    public function testRejectsExistingIdWithDifferentData(): void
    {
        $category = $this->createCategory('Shoes');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::exactly(2))->method('getById')->willReturn($this->createCategory('Other'));
        $repository->expects(self::never())->method('save');

        $this->expectException(CategoryAlreadyExistByIdException::class);
        (new CreateCategoryApplicationService(new SaveCategoryApplicationService($repository), $repository))->create($category);
    }

    private function createCategory(string $name): Category
    {
        return Category::create(
            new CategoryId('30000000-0000-4000-8000-000000000001'),
            new CategoryName($name),
            new CategoryReference('shoes'),
            new CategoryActive(true),
        );
    }
}

