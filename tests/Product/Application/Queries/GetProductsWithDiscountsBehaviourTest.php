<?php

declare(strict_types=1);

namespace App\Tests\Product\Application\Queries;


use App\Tests\Shared\TestInfrastructure\CatalogTest;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Infrastructure\Persistence\Memory\ProductDiscountInMemoryRepository;
use Catalog\Product\Infrastructure\Persistence\Memory\ProductInMemoryRepository;
use Catalog\Product\Application\Responses\ProductResponseMapper;
use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsApplicationService;
use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsQuery;
use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsQueryHandler;
use Catalog\Product\Domain\Services\MatchProductsDiscountsService;

class GetProductsWithDiscountsBehaviourTest extends CatalogTest
{
    private ProductInMemoryRepository $productRepository;
    private ProductDiscountInMemoryRepository $productDiscountRepository;

    protected function setUp(): void
    {
        $this->productRepository = new ProductInMemoryRepository();
        $this->productDiscountRepository = new ProductDiscountInMemoryRepository();
        parent::setUp();
    }

    public function testGetAllProductsWithDiscounts(): void
    {
        $query = new GetProductsWithDiscountsQuery(null);
        $categoryRepository = $this->createCategoryRepository();
        $queryHandler = new GetProductsWithDiscountsQueryHandler(
            new GetProductsWithDiscountsApplicationService(
                $this->productRepository,
                $this->productDiscountRepository,
                $categoryRepository,
                new ProductResponseMapper($categoryRepository),
            ),
            new MatchProductsDiscountsService(),
        );

        $productsWithDiscounts = $queryHandler->handle($query);

        self::assertCount(5, $productsWithDiscounts);
    }

    private function createCategoryRepository(): CategoryRepository
    {
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getAll')->willReturn([
            $this->createCategory('20000000-0000-4000-8000-000000000001', 'boots'),
            $this->createCategory('20000000-0000-4000-8000-000000000002', 'sandals'),
            $this->createCategory('20000000-0000-4000-8000-000000000003', 'sneakers'),
        ]);

        return $categoryRepository;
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
