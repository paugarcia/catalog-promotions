<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProductsWithDiscounts;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Application\Responses\ProductResponseMapper;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\Repository\ProductRepository;

final readonly class GetProductsWithDiscountsApplicationService
{
    public function __construct(
        private ProductRepository $productRepository,
        private ProductDiscountRepository $productDiscountRepository,
        private CategoryRepository $categoryRepository,
        private ProductResponseMapper $productResponseMapper,
    ) {
    }

    /** @return array<string, \Catalog\Product\Domain\Product> */
    public function getAllProducts(): array
    {
        return $this->productRepository->getAll();
    }

    /** @return array<string, \Catalog\Product\Domain\Product> */
    public function getAllProductsByCategory(CategoryId $categoryId): array
    {
        return $this->productRepository->getByCategoryId($categoryId);
    }

    public function getCategoryByReference(CategoryReference $categoryReference): ?Category
    {
        return $this->categoryRepository->getByReference($categoryReference);
    }

    /** @return list<\Catalog\Product\Domain\ProductDiscount> */
    public function getAllDiscounts(): array
    {
        return $this->productDiscountRepository->getAll();
    }

    /**
     * @param array<string, array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     categoryId: string,
     *     price: array{
     *         original: int,
     *         final: int,
     *         currency: string,
     *         discount_percentage: string|null
     *     }
     * }> $products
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
    public function mapProductsWithDiscounts(array $products): array
    {
        return $this->productResponseMapper->mapProductsWithDiscounts($products);
    }
}
