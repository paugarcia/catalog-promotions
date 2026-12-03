<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\SaveProduct;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Application\TransactionManager;

final readonly class SaveProductApplicationService
{
    public function __construct(
        private ProductRepository $repository,
        private CategoryRepository $categoryRepository,
        private TransactionManager $transactionManager,
    ) {
    }

    public function save(
        ProductId $productId,
        ProductSku $productSku,
        ProductName $productName,
        CategoryReference $categoryReference,
        ProductPrice $productPrice
    ): void {
        $this->transactionManager->run(function () use ($productId, $productSku, $productName, $categoryReference, $productPrice): void {
            $this->ensureIdIsAvailable($productId);

            $this->ensureSkuIsAvailable($productSku);

            $category = $this->categoryRepository->getByReferenceForUpdate($categoryReference);

            if ($category === null) {
                throw new CategoryNotFoundException($categoryReference);
            }

            if (!$category->isActive()) {
                throw new InactiveCategoryException($categoryReference);
            }

            $product = Product::create($productId, $productSku, $productName, $category->categoryId(), $productPrice);
            $this->repository->save($product);
        });
    }

    private function ensureIdIsAvailable(ProductId $productId): void
    {
        if ($this->repository->getById($productId) !== null) {
            throw new ProductAlreadyExistByIdException($productId);
        }
    }

    private function ensureSkuIsAvailable(ProductSku $productSku): void
    {
        if ($this->repository->getBySku($productSku) !== null) {
            throw new ProductAlreadyExistBySkuException($productSku);
        }
    }
}
