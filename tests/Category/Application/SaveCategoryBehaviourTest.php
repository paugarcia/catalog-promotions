<?php

declare(strict_types=1);

namespace App\Tests\Category\Application;

use Catalog\Category\Application\Commands\SaveCategory\SaveCategoryApplicationService;
use Catalog\Category\Application\Commands\SaveCategory\SaveCategoryCommand;
use Catalog\Category\Application\Commands\SaveCategory\SaveCategoryCommandHandler;
use Catalog\Category\Application\Queries\GetCategories\GetCategoriesQuery;
use Catalog\Category\Application\Queries\GetCategories\GetCategoriesQueryHandler;
use Catalog\Category\Application\Queries\GetCategoryById\GetCategoryByIdQuery;
use Catalog\Category\Application\Queries\GetCategoryById\GetCategoryByIdQueryHandler;
use Catalog\Category\Application\Queries\GetCategoryByReference\GetCategoryByReferenceQuery;
use Catalog\Category\Application\Queries\GetCategoryByReference\GetCategoryByReferenceQueryHandler;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use PHPUnit\Framework\TestCase;

final class SaveCategoryBehaviourTest extends TestCase
{
    public function testSavesAndQueriesCategory(): void
    {
        $category = Category::create(
            new CategoryId('30000000-0000-4000-8000-000000000001'),
            new CategoryName('Accessories'),
            new CategoryReference('accessories'),
            new CategoryActive(true),
        );
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::exactly(2))
            ->method('getById')
            ->willReturnOnConsecutiveCalls(null, $category);
        $repository->expects(self::exactly(2))
            ->method('getByReference')
            ->willReturnOnConsecutiveCalls(null, $category);
        $repository->expects(self::once())->method('save')->with(self::callback(
            static fn (Category $savedCategory): bool => $savedCategory->toArray() === $category->toArray()
        ));
        $repository->expects(self::once())->method('getAll')->willReturn([$category]);
        $commandHandler = new SaveCategoryCommandHandler(new SaveCategoryApplicationService($repository));
        $categoryId = '30000000-0000-4000-8000-000000000001';

        $commandHandler->handle(new SaveCategoryCommand($categoryId, 'Accessories', 'accessories', true));

        $category = (new GetCategoryByIdQueryHandler($repository))
            ->handle(new GetCategoryByIdQuery($categoryId));
        self::assertNotNull($category);

        self::assertSame([
            'id' => $categoryId,
            'name' => 'Accessories',
            'reference' => 'accessories',
            'active' => true,
        ], $category->toArray());
        self::assertSame(
            $category->toArray(),
            (new GetCategoryByReferenceQueryHandler($repository))
                ->handle(new GetCategoryByReferenceQuery('accessories'))
                ?->toArray()
        );
        self::assertSame([$category], (new GetCategoriesQueryHandler($repository))->handle(new GetCategoriesQuery()));
    }

    public function testRejectsDuplicateReference(): void
    {
        $existingCategory = $this->createCategory('30000000-0000-4000-8000-000000000002', 'stationery');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::once())->method('getById')->willReturn(null);
        $repository->expects(self::once())->method('getByReference')->willReturn($existingCategory);
        $service = new SaveCategoryApplicationService($repository);

        $this->expectException(CategoryAlreadyExistByReferenceException::class);
        $this->expectExceptionMessage(sprintf(
            CategoryAlreadyExistByReferenceException::MESSAGE_TEMPLATE,
            'stationery'
        ));
        $service->save($this->createCategory('30000000-0000-4000-8000-000000000003', 'stationery'));
    }

    public function testRejectsDuplicateId(): void
    {
        $categoryId = '20000000-0000-4000-8000-000000000001';
        $existingCategory = $this->createCategory($categoryId, 'boots');
        $repository = $this->createMock(CategoryRepository::class);
        $repository->expects(self::once())->method('getById')->willReturn($existingCategory);
        $repository->expects(self::never())->method('getByReference');
        $service = new SaveCategoryApplicationService($repository);

        $this->expectException(CategoryAlreadyExistByIdException::class);
        $this->expectExceptionMessage(sprintf(CategoryAlreadyExistByIdException::MESSAGE_TEMPLATE, $categoryId));
        $service->save($this->createCategory($categoryId, 'new-reference'));
    }

    private function createCategory(string $id, string $reference): Category
    {
        return Category::create(
            new CategoryId($id),
            new CategoryName($reference),
            new CategoryReference($reference),
            new CategoryActive(true),
        );
    }
}
