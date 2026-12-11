<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\CreateCategory;

use Catalog\Category\Application\Commands\SaveCategory\SaveCategoryApplicationService;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Repository\CategoryRepository;

final readonly class CreateCategoryApplicationService
{
    public function __construct(
        private SaveCategoryApplicationService $saveCategory,
        private CategoryRepository $categoryRepository,
    ) {
    }

    public function create(Category $category): void
    {
        try {
            $this->saveCategory->save($category);
        } catch (CategoryAlreadyExistByIdException $exception) {
            $existingCategory = $this->categoryRepository->getById($category->categoryId());
            if ($existingCategory !== null && $existingCategory->toArray() === $category->toArray()) {
                throw new CategoryAlreadyCreatedException();
            }

            throw $exception;
        }
    }
}

