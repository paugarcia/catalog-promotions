<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProductsWithDiscounts;

use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\Services\MatchProductsDiscountsService;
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
            $category = $this->applicationService->getCategoryByReference(
                new CategoryReference($query->filterCategory())
            );
            $products = $category === null
                ? []
                : $this->applicationService->getAllProductsByCategory($category->categoryId());
        } else {
            $products = $this->applicationService->getAllProducts();
        }

        $productsDiscounts = $this->applicationService->getAllDiscounts();

        if (!empty($products)) {
            $matchedProducts = ($this->matchProductsDiscountsService)($products, $productsDiscounts);
            $response = $this->applicationService->mapProductsWithDiscounts($matchedProducts);
        }

        return $response;
    }
}
