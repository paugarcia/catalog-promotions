<?php

declare(strict_types=1);

namespace Catalog\Category\Domain;

use Catalog\Category\Domain\Exceptions\ActiveCategoryCannotBeDeletedException;
use Catalog\Category\Domain\Exceptions\CategoryWithProductsCannotBeDeletedException;
use Catalog\Category\Domain\ValueObjects\CategoryId;

final readonly class DeletedCategory
{
    public function __construct(private Category $category, bool $hasProducts)
    {
        $this->ensureCanBeDeleted($hasProducts);
    }

    public function categoryId(): CategoryId
    {
        return $this->category->categoryId();
    }

    private function ensureCanBeDeleted(bool $hasProducts): void
    {
        if ($this->category->isActive()) {
            throw new ActiveCategoryCannotBeDeletedException();
        }

        if ($hasProducts) {
            throw new CategoryWithProductsCannotBeDeletedException();
        }
    }
}
