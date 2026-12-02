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
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Category\Infrastructure\Persistence\Memory\CategoryInMemoryRepository;
use PHPUnit\Framework\TestCase;

final class SaveCategoryBehaviourTest extends TestCase
{
    public function testSavesAndQueriesCategory(): void
    {
        $repository = new CategoryInMemoryRepository();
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
        self::assertContains(
            $category,
            (new GetCategoriesQueryHandler($repository))->handle(new GetCategoriesQuery())
        );
    }

    public function testRejectsDuplicateReference(): void
    {
        $repository = new CategoryInMemoryRepository();
        $service = new SaveCategoryApplicationService($repository);
        $service->save($this->createCategory('30000000-0000-4000-8000-000000000002', 'stationery'));

        $this->expectException(CategoryAlreadyExistByReferenceException::class);
        $this->expectExceptionMessage(sprintf(
            CategoryAlreadyExistByReferenceException::MESSAGE_TEMPLATE,
            'stationery'
        ));
        $service->save($this->createCategory('30000000-0000-4000-8000-000000000003', 'stationery'));
    }

    public function testRejectsDuplicateId(): void
    {
        $repository = new CategoryInMemoryRepository();
        $service = new SaveCategoryApplicationService($repository);
        $categoryId = '20000000-0000-4000-8000-000000000001';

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
