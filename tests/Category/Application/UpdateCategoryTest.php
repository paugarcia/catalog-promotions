<?php

declare(strict_types=1);

namespace App\Tests\Category\Application;

use Catalog\Category\Application\Commands\UpdateCategory\UpdateCategoryCommand;
use Catalog\Category\Application\Commands\UpdateCategory\UpdateCategoryApplicationService;
use Catalog\Category\Application\Commands\UpdateCategory\UpdateCategoryCommandHandler;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundByIdException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager;
use PHPUnit\Framework\TestCase;

final class UpdateCategoryTest extends TestCase
{
    public function testUpdatesOnlyProvidedFields(): void
    {
        $category = Category::create(
            new CategoryId('10000000-0000-4000-8000-000000000001'),
            new CategoryName('Original'),
            new CategoryReference('original'),
            new CategoryActive(true),
        );
        $repository = $this->createMock(CategoryRepository::class);
        $repository->method('getByIdForUpdate')->willReturn($category);
        $repository->expects(self::once())->method('update')->with(self::callback(
            static fn (Category $updated): bool => $updated->categoryId() === $category->categoryId()
                && $updated->createdAt() === $category->createdAt()
                && $updated->categoryName()->value() === 'Updated'
                && $updated->categoryReference()->value() === 'original'
                && $updated->isActive()
        ))->willReturn(true);

        (new UpdateCategoryCommandHandler(new UpdateCategoryApplicationService($repository, new ImmediateTransactionManager())))->handle(new UpdateCategoryCommand(
            $category->categoryId()->value(), 'Updated', null, null,
        ));
    }

    public function testRejectsMissingCategory(): void
    {
        $repository = $this->createMock(CategoryRepository::class);
        $repository->method('getByIdForUpdate')->willReturn(null);
        $repository->expects(self::never())->method('update');

        $this->expectException(CategoryNotFoundByIdException::class);
        (new UpdateCategoryCommandHandler(new UpdateCategoryApplicationService($repository, new ImmediateTransactionManager())))->handle(new UpdateCategoryCommand(
            '10000000-0000-4000-8000-000000000001', 'Updated', null, null,
        ));
    }

    public function testRejectsCategoryDeletedDuringUpdate(): void
    {
        $category = Category::create(
            new CategoryId('10000000-0000-4000-8000-000000000001'),
            new CategoryName('Original'),
            new CategoryReference('original'),
            new CategoryActive(true),
        );
        $repository = $this->createMock(CategoryRepository::class);
        $repository->method('getByIdForUpdate')->willReturn($category);
        $repository->expects(self::once())->method('update')->willReturn(false);

        $this->expectException(CategoryNotFoundByIdException::class);
        (new UpdateCategoryCommandHandler(new UpdateCategoryApplicationService($repository, new ImmediateTransactionManager())))->handle(
            new UpdateCategoryCommand($category->categoryId()->value(), 'Updated', null, null),
        );
    }

    public function testRejectsUpdateWithoutFields(): void
    {
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::never())->method('getByIdForUpdate');

        $this->expectException(\InvalidArgumentException::class);
        (new UpdateCategoryCommandHandler(new UpdateCategoryApplicationService($repository, new ImmediateTransactionManager())))->handle(
            new UpdateCategoryCommand('10000000-0000-4000-8000-000000000001', null, null, null),
        );
    }
}

