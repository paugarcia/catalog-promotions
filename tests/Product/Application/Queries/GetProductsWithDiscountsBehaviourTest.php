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
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Product\Application\Responses\ProductResponseMapper;
use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsApplicationService;
use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsQuery;
use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsQueryHandler;
use Catalog\Product\Domain\Services\MatchProductsDiscountsService;

class GetProductsWithDiscountsBehaviourTest extends CatalogTest
{
    public function testGetAllProductsWithDiscounts(): void
    {
        $query = new GetProductsWithDiscountsQuery(null);
        $categoryRepository = $this->createCategoryRepository();
        $queryHandler = new GetProductsWithDiscountsQueryHandler(
            new GetProductsWithDiscountsApplicationService(
                $this->createProductRepository(),
                $this->createProductDiscountRepository(),
                $categoryRepository,
                new ProductResponseMapper($categoryRepository),
            ),
            new MatchProductsDiscountsService(),
        );

        $productsWithDiscounts = $queryHandler->handle($query);

        self::assertCount(5, $productsWithDiscounts);
    }

    private function createProductRepository(): ProductRepository
    {
        $products = [];
        foreach ([
            ['1', 'BV Lean leather ankle boots', '1', 89000],
            ['2', 'BV Lean leather ankle boots', '1', 99000],
            ['3', 'Ashlington leather ankle boots', '1', 89000],
            ['4', 'Naima embellished suede sandals', '2', 79500],
            ['5', 'Nathane leather sneakers', '3', 59000],
        ] as [$number, $name, $categoryNumber, $price]) {
            $products['00000' . $number] = Product::create(
                new ProductId('10000000-0000-4000-8000-00000000000' . $number),
                new ProductSku('00000' . $number),
                new ProductName($name),
                new CategoryId('20000000-0000-4000-8000-00000000000' . $categoryNumber),
                new ProductPrice($price),
            );
        }
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getAll')->willReturn($products);

        return $productRepository;
    }

    private function createProductDiscountRepository(): ProductDiscountRepository
    {
        $productDiscountRepository = $this->createMock(ProductDiscountRepository::class);
        $productDiscountRepository->method('getAll')->willReturn([
            ProductDiscount::create(new DiscountPercentage(30), null, new CategoryId('20000000-0000-4000-8000-000000000001')),
            ProductDiscount::create(new DiscountPercentage(15), new ProductSku('000003'), null),
        ]);

        return $productDiscountRepository;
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
