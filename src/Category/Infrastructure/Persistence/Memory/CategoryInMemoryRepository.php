<?php

declare(strict_types=1);

namespace Catalog\Category\Infrastructure\Persistence\Memory;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;

final class CategoryInMemoryRepository implements CategoryRepository
{
    /** @var array<string, Category> */
    private array $categories = [];

    public function __construct()
    {
        foreach ([
            ['20000000-0000-4000-8000-000000000001', 'boots'],
            ['20000000-0000-4000-8000-000000000002', 'sandals'],
            ['20000000-0000-4000-8000-000000000003', 'sneakers'],
        ] as [$id, $reference]) {
            $category = Category::create(
                new CategoryId($id),
                new CategoryName($reference),
                new CategoryReference($reference),
                new CategoryActive(true),
            );
            $this->categories[$id] = $category;
        }
    }

    public function getAll(): array
    {
        return array_values($this->categories);
    }

    public function save(Category $category): void
    {
        if (isset($this->categories[$category->categoryId()->value()])) {
            throw new CategoryAlreadyExistByIdException($category->categoryId());
        }

        if ($this->getByReference($category->categoryReference()) !== null) {
            throw new CategoryAlreadyExistByReferenceException($category->categoryReference());
        }

        $this->categories[$category->categoryId()->value()] = $category;
    }

    public function getById(CategoryId $categoryId): ?Category
    {
        return $this->categories[$categoryId->value()] ?? null;
    }

    public function getByReference(CategoryReference $categoryReference): ?Category
    {
        foreach ($this->categories as $category) {
            if ($category->categoryReference()->value() === $categoryReference->value()) {
                return $category;
            }
        }

        return null;
    }
}
