<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\CreateCategory;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Repository\CategoryRepository;

final readonly class CreateCategoryApplicationService
{
    public function __construct(private CategoryRepository $categoryRepository)
    {
    }

    public function create(Category $category): void
    {
        try {
            $this->save($category);
        } catch (CategoryAlreadyExistByIdException $exception) {
            $existingCategory = $this->categoryRepository->getById($category->categoryId());
            if ($existingCategory !== null && $existingCategory->toArray() === $category->toArray()) {
                throw new CategoryAlreadyCreatedException();
            }

            throw $exception;
        }
    }

    private function save(Category $category): void
    {
        if ($this->categoryRepository->getById($category->categoryId()) !== null) {
            throw new CategoryAlreadyExistByIdException($category->categoryId());
        }

        if ($this->categoryRepository->getByReference($category->categoryReference()) !== null) {
            throw new CategoryAlreadyExistByReferenceException($category->categoryReference());
        }

        $this->categoryRepository->save($category);
    }
}
