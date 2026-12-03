<?php

declare(strict_types=1);

namespace Catalog\Category\Infrastructure\Persistence\Doctrine;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class CategoryDoctrineRepository implements CategoryRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function getAll(): array
    {
        return array_map(
            fn (array $categoryData): Category => $this->hydrateCategory($categoryData),
            $this->connection->fetchAllAssociative('SELECT * FROM categories ORDER BY reference')
        );
    }

    public function save(Category $category): void
    {
        $timestamp = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.u');

        try {
            $this->connection->insert('categories', [
                'id' => $category->categoryId()->value(),
                'name' => $category->categoryName()->value(),
                'reference' => $category->categoryReference()->value(),
                'active' => (int) $category->categoryActive()->value(),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($this->getById($category->categoryId()) !== null) {
                throw new CategoryAlreadyExistByIdException($category->categoryId());
            }

            if ($this->getByReference($category->categoryReference()) !== null) {
                throw new CategoryAlreadyExistByReferenceException($category->categoryReference());
            }

            throw $exception;
        }
    }

    public function getById(CategoryId $categoryId): ?Category
    {
        $categoryData = $this->connection->fetchAssociative(
            'SELECT * FROM categories WHERE id = ?',
            [$categoryId->value()]
        );

        return $categoryData === false ? null : $this->hydrateCategory($categoryData);
    }

    public function getByReference(CategoryReference $categoryReference): ?Category
    {
        $categoryData = $this->connection->fetchAssociative(
            'SELECT * FROM categories WHERE reference = ?',
            [$categoryReference->value()]
        );

        return $categoryData === false ? null : $this->hydrateCategory($categoryData);
    }

    /** @param array<string, mixed> $categoryData */
    private function hydrateCategory(array $categoryData): Category
    {
        $categoryId = $categoryData['id'] ?? null;
        $categoryName = $categoryData['name'] ?? null;
        $categoryReference = $categoryData['reference'] ?? null;
        $categoryActive = $categoryData['active'] ?? null;

        if (
            !is_string($categoryId)
            || !is_string($categoryName)
            || !is_string($categoryReference)
            || (!is_int($categoryActive) && !is_string($categoryActive))
        ) {
            throw new \UnexpectedValueException('The category row has an invalid shape.');
        }

        return Category::create(
            new CategoryId($categoryId),
            new CategoryName($categoryName),
            new CategoryReference($categoryReference),
            new CategoryActive((bool) $categoryActive),
        );
    }
}
