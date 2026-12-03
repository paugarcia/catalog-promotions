<?php

declare(strict_types=1);

namespace Catalog\Category\Domain;

use Catalog\Category\Domain\Exceptions\ActiveCategoryCannotBeDeletedException;
use Catalog\Category\Domain\Exceptions\CategoryWithProductsCannotBeDeletedException;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryCreatedAt;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;

final class Category
{
    public function __construct(
        private readonly CategoryId $categoryId,
        private readonly CategoryName $categoryName,
        private readonly CategoryReference $categoryReference,
        private readonly CategoryActive $categoryActive,
        private readonly CategoryCreatedAt $createdAt,
    ) {
    }

    public static function create(
        CategoryId $categoryId,
        CategoryName $categoryName,
        CategoryReference $categoryReference,
        CategoryActive $categoryActive,
        ?CategoryCreatedAt $createdAt = null,
    ): self {
        return new self($categoryId, $categoryName, $categoryReference, $categoryActive, $createdAt ?? CategoryCreatedAt::now());
    }

    public function categoryId(): CategoryId
    {
        return $this->categoryId;
    }

    public function categoryName(): CategoryName
    {
        return $this->categoryName;
    }

    public function categoryReference(): CategoryReference
    {
        return $this->categoryReference;
    }

    public function categoryActive(): CategoryActive
    {
        return $this->categoryActive;
    }

    public function isActive(): bool
    {
        return $this->categoryActive->value();
    }

    public function createdAt(): CategoryCreatedAt
    {
        return $this->createdAt;
    }

    public function update(
        CategoryName $categoryName,
        CategoryReference $categoryReference,
        CategoryActive $categoryActive,
    ): self {
        return new self($this->categoryId, $categoryName, $categoryReference, $categoryActive, $this->createdAt);
    }

    public function ensureCanBeDeleted(bool $hasProducts): void
    {
        if ($this->isActive()) {
            throw new ActiveCategoryCannotBeDeletedException();
        }

        if ($hasProducts) {
            throw new CategoryWithProductsCannotBeDeletedException();
        }
    }

    /**
     * @return array{id: string, name: string, reference: string, active: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->categoryId->value(),
            'name' => $this->categoryName->value(),
            'reference' => $this->categoryReference->value(),
            'active' => $this->categoryActive->value(),
        ];
    }
}
