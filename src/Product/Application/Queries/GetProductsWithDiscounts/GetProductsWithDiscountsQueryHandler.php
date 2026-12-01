<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProductsWithDiscounts;

use Catalog\Product\Domain\Services\MatchProductsDiscountsService;
use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Shared\Application\QueryHandler;

final readonly class GetProductsWithDiscountsQueryHandler implements QueryHandler
{
    public function __construct(
        private GetProductsWithDiscountsApplicationService $applicationService,
        private MatchProductsDiscountsService $matchProductsDiscountsService,
    )
    {
    }

    /**
     * @return array<string, array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     category: string,
     *     price: array{
     *         original: int,
     *         final: int,
     *         currency: string,
     *         discount_percentage: string|null
     *     }
     * }>
     */
    public function handle(GetProductsWithDiscountsQuery $query): array
    {
        $response = [];
        if ($query->filterCategory() !== null) {
            $productCategoryToFilter = new ProductCategory($query->filterCategory());
            $products = $this->applicationService->getAllProductsByCategory($productCategoryToFilter);
        } else {
            $products = $this->applicationService->getAllProducts();
        }

        $productsDiscounts = $this->applicationService->getAllDiscounts();

        if (!empty($products)) {
            $response = ($this->matchProductsDiscountsService)($products, $productsDiscounts);
        }

        return $response;
    }
}
