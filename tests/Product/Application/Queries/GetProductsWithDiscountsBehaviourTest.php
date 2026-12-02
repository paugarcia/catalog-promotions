<?php

declare(strict_types=1);

namespace App\Tests\Product\Application\Queries;


use App\Tests\Shared\TestInfrastructure\CatalogTest;

use Catalog\Product\Infrastructure\Persistence\Memory\ProductDiscountInMemoryRepository;
use Catalog\Product\Infrastructure\Persistence\Memory\ProductInMemoryRepository;
use Catalog\Category\Infrastructure\Persistence\Memory\CategoryInMemoryRepository;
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
        $categoryRepository = new CategoryInMemoryRepository();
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

}
