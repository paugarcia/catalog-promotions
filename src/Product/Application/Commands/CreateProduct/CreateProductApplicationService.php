<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\CreateProduct;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Application\TransactionManager;

final readonly class CreateProductApplicationService
{
    public function __construct(
        private ProductRepository $productRepository,
        private CategoryRepository $categoryRepository,
        private TransactionManager $transactionManager,
    ) {
    }

    public function create(
        ProductId $productId,
        ProductSku $productSku,
        ProductName $productName,
        CategoryReference $categoryReference,
        ProductPrice $productPrice,
    ): void {
        try {
            $this->transactionManager->run(function () use ($productId, $productSku, $productName, $categoryReference, $productPrice): void {
                $this->rejectExistingProduct($productId, $productSku, $productName, $categoryReference, $productPrice);
                $category = $this->lockAssignableCategory($categoryReference);
                $this->productRepository->save(
                    Product::create($productId, $productSku, $productName, $category->categoryId(), $productPrice)
                );
            });
        } catch (ProductAlreadyExistByIdException $exception) {
            $this->rejectExistingProduct($productId, $productSku, $productName, $categoryReference, $productPrice);

            throw $exception;
        }
    }

    private function rejectExistingProduct(
        ProductId $productId,
        ProductSku $productSku,
        ProductName $productName,
        CategoryReference $categoryReference,
        ProductPrice $productPrice,
    ): void {
        $existingProduct = $this->productRepository->getById($productId);
        if ($existingProduct === null) {
            return;
        }

        $requestedCategory = $this->categoryRepository->getByReference($categoryReference);
        if (
            $requestedCategory !== null
            && $existingProduct->equals(
                Product::create($productId, $productSku, $productName, $requestedCategory->categoryId(), $productPrice)
            )
        ) {
            throw new ProductAlreadyCreatedException();
        }

        throw new ProductAlreadyExistByIdException($productId);
    }

    private function lockAssignableCategory(CategoryReference $categoryReference): Category
    {
        $category = $this->categoryRepository->getByReferenceForUpdate($categoryReference);
        if ($category === null) {
            throw new CategoryNotFoundException($categoryReference);
        }

        if (!$category->isActive()) {
            throw new InactiveCategoryException($categoryReference);
        }

        return $category;
    }
}
