<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\UpdateCategory;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundByIdException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Shared\Application\TransactionManager;

final readonly class UpdateCategoryApplicationService
{
    public function __construct(
        private CategoryRepository $categoryRepository,
        private TransactionManager $transactionManager,
    ) {
    }

    public function update(string $categoryId, ?string $name, ?string $reference, ?bool $active): void
    {
        if ($name === null && $reference === null && $active === null) {
            throw new \InvalidArgumentException('At least one category field is required.');
        }

        $categoryId = new CategoryId($categoryId);
        $this->transactionManager->run(function () use ($categoryId, $name, $reference, $active): void {
            $category = $this->categoryRepository->getByIdForUpdate($categoryId);
            if ($category === null) {
                throw new CategoryNotFoundByIdException($categoryId);
            }

            $updatedCategory = $category->update(
                $name === null ? $category->categoryName() : new CategoryName($name),
                $reference === null ? $category->categoryReference() : new CategoryReference($reference),
                $active === null ? $category->categoryActive() : new CategoryActive($active),
            );

            if (!$this->categoryRepository->update($updatedCategory)) {
                throw new CategoryNotFoundByIdException($categoryId);
            }
        });
    }
}

