<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\DeleteCategory;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundByIdException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Shared\Application\TransactionManager;

final readonly class DeleteCategoryApplicationService
{
    public function __construct(
        private CategoryRepository $categoryRepository,
        private ProductRepository $productRepository,
        private TransactionManager $transactionManager,
    ) {
    }

    public function delete(string $categoryId): void
    {
        $categoryId = new CategoryId($categoryId);
        $this->transactionManager->run(function () use ($categoryId): void {
            $category = $this->categoryRepository->getByIdForUpdate($categoryId);
            if ($category === null) {
                throw new CategoryNotFoundByIdException($categoryId);
            }

            $hasProducts = $this->productRepository->getByCategoryId($categoryId) !== [];
            $this->categoryRepository->delete($category->delete($hasProducts));
        });
    }
}

