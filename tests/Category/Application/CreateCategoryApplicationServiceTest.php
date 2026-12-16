<?php

declare(strict_types=1);

namespace App\Tests\Category\Application;

use Catalog\Category\Application\Commands\CreateCategory\CategoryAlreadyCreatedException;
use Catalog\Category\Application\Commands\CreateCategory\CreateCategoryApplicationService;
use Catalog\Category\Application\Commands\CreateCategory\CreateCategoryCommand;
use Catalog\Category\Application\Commands\CreateCategory\CreateCategoryCommandHandler;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use PHPUnit\Framework\TestCase;

final class CreateCategoryApplicationServiceTest extends TestCase
{
    private const string CATEGORY_ID = '30000000-0000-4000-8000-000000000001';

    public function testCreatesNewCategory(): void
    {
        $category = $this->createCategory('Shoes');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::once())->method('getById')->willReturn(null);
        $repository->expects(self::once())->method('getByReference')->willReturn(null);
        $repository->expects(self::once())->method('save')->with($category);

        (new CreateCategoryApplicationService($repository))->create($category);
    }

    public function testCommandHandlerCreatesCategoryFromCommand(): void
    {
        $expectedCategory = $this->createCategory('Shoes');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->method('getById')->willReturn(null);
        $repository->method('getByReference')->willReturn(null);
        $repository->expects(self::once())->method('save')->with(self::callback(
            static fn (Category $savedCategory): bool => $savedCategory->toArray() === $expectedCategory->toArray()
        ));

        (new CreateCategoryCommandHandler(new CreateCategoryApplicationService($repository)))
            ->handle(new CreateCategoryCommand(self::CATEGORY_ID, 'Shoes', 'shoes', true));
    }

    public function testReportsIdenticalRetry(): void
    {
        $category = $this->createCategory('Shoes');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::exactly(2))->method('getById')->willReturn($this->createCategory('Shoes'));
        $repository->expects(self::never())->method('save');

        $this->expectException(CategoryAlreadyCreatedException::class);
        (new CreateCategoryApplicationService($repository))->create($category);
    }

    public function testRejectsExistingIdWithDifferentData(): void
    {
        $category = $this->createCategory('Shoes');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::exactly(2))->method('getById')->willReturn($this->createCategory('Other'));
        $repository->expects(self::never())->method('getByReference');
        $repository->expects(self::never())->method('save');

        $this->expectException(CategoryAlreadyExistByIdException::class);
        $this->expectExceptionMessage(sprintf(CategoryAlreadyExistByIdException::MESSAGE_TEMPLATE, self::CATEGORY_ID));
        (new CreateCategoryApplicationService($repository))->create($category);
    }

    public function testRejectsDuplicateReference(): void
    {
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::once())->method('getById')->willReturn(null);
        $repository->expects(self::once())->method('getByReference')->willReturn(Category::create(
            new CategoryId('30000000-0000-4000-8000-000000000002'),
            new CategoryName('Other'),
            new CategoryReference('shoes'),
            new CategoryActive(true),
        ));
        $repository->expects(self::never())->method('save');

        $this->expectException(CategoryAlreadyExistByReferenceException::class);
        $this->expectExceptionMessage(sprintf(CategoryAlreadyExistByReferenceException::MESSAGE_TEMPLATE, 'shoes'));
        (new CreateCategoryApplicationService($repository))->create($this->createCategory('Shoes'));
    }

    private function createCategory(string $name): Category
    {
        return Category::create(
            new CategoryId(self::CATEGORY_ID),
            new CategoryName($name),
            new CategoryReference('shoes'),
            new CategoryActive(true),
        );
    }
}
