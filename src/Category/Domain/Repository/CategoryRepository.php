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

    /**
     * Persists the category's current state; unchanged fields are not rewritten.
     *
     * @return bool true when the category still exists and is not deleted, whether or not any field changed;
     *              false when it is missing or was deleted, so nothing could be updated
     */
    public function update(Category $category): bool;

    public function getById(CategoryId $categoryId): ?Category;

    public function getByIdForUpdate(CategoryId $categoryId): ?Category;

    public function getByReferenceForUpdate(CategoryReference $categoryReference): ?Category;

    /** Soft-deletes a category that Category::delete() has marked as deleted. */
    public function delete(Category $category): void;

    public function getByReference(CategoryReference $categoryReference): ?Category;
}
