<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\UpdateProduct;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\Exceptions\ProductNotFoundByIdException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Shared\Application\TransactionManager;

final readonly class UpdateProductApplicationService
{
    public function __construct(
        private ProductRepository $productRepository,
        private CategoryRepository $categoryRepository,
        private TransactionManager $transactionManager,
    ) {
    }

    public function update(string $productId, ?string $name, ?string $category, ?int $price): void
    {
        if ($name === null && $category === null && $price === null) {
            throw new \InvalidArgumentException('At least one product field is required.');
        }

        $productId = new ProductId($productId);
        $this->transactionManager->run(function () use ($productId, $name, $category, $price): void {
            $product = $this->productRepository->getByIdForUpdate($productId);
            if ($product === null) {
                throw new ProductNotFoundByIdException($productId);
            }

            $updatedProduct = $product->update(
                $name === null ? $product->productName() : new ProductName($name),
                $category === null ? $product->categoryId() : $this->resolveCategoryId($product, new CategoryReference($category)),
                $price === null ? $product->productPrice() : new ProductPrice($price),
            );

            if (!$this->productRepository->updateIfNotDeleted($updatedProduct)) {
                throw new ProductNotFoundByIdException($productId);
            }
        });
    }

    private function resolveCategoryId(Product $product, CategoryReference $categoryReference): CategoryId
    {
        $category = $this->categoryRepository->getByReferenceForUpdate($categoryReference);
        if ($category === null) {
            throw new CategoryNotFoundException($categoryReference);
        }

        if ($category->categoryId()->value() === $product->categoryId()->value()) {
            return $product->categoryId();
        }

        if (!$category->isActive()) {
            throw new InactiveCategoryException($categoryReference);
        }

        return $category->categoryId();
    }
}
