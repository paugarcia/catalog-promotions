<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProductsWithDiscounts;

use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductCategory;

final readonly class GetProductsWithDiscountsApplicationService
{
    public function __construct(
        private ProductRepository $productRepository,
        private ProductDiscountRepository $productDiscountRepository,
    )
    {
    }

    /** @return array<string, \Catalog\Product\Domain\Product> */
    public function getAllProducts(): array
    {
        return $this->productRepository->getAll();
    }

    /** @return array<string, \Catalog\Product\Domain\Product> */
    public function getAllProductsByCategory(ProductCategory $productCategory): array
    {
        return $this->productRepository->getByProductCategory($productCategory);
    }

    /** @return list<\Catalog\Product\Domain\ProductDiscount> */
    public function getAllDiscounts(): array
    {
        return $this->productDiscountRepository->getAll();
    }
}
