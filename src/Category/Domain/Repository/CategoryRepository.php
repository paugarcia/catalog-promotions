<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Repository;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryReference;

interface CategoryRepository
{
    /** @return list<Category> */
    public function getAll(): array;

    public function save(Category $category): void;

    public function update(Category $category): bool;

    public function getById(CategoryId $categoryId): ?Category;

    public function getByIdForUpdate(CategoryId $categoryId): ?Category;

    public function getByReferenceForUpdate(CategoryReference $categoryReference): ?Category;

    public function delete(CategoryId $categoryId): void;

    public function getByReference(CategoryReference $categoryReference): ?Category;
}
