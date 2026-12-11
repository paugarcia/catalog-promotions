<?php

declare(strict_types=1);

namespace Catalog\Category\Infrastructure\Persistence\Doctrine;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryCreatedAt;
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
            $this->connection->fetchAllAssociative('SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY reference')
        );
    }

    public function save(Category $category): void
    {
        $categoryCreatedAt = $category->createdAt()->toMicrosecondString();

        try {
            $this->connection->insert('categories', [
                'id' => $category->categoryId()->value(),
                'name' => $category->categoryName()->value(),
                'reference' => $category->categoryReference()->value(),
                'active' => (int) $category->categoryActive()->value(),
                'created_at' => $categoryCreatedAt,
                'updated_at' => $categoryCreatedAt,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($this->connection->fetchOne('SELECT 1 FROM categories WHERE id = ?', [$category->categoryId()->value()]) !== false) {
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
            'SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL',
            [$categoryId->value()]
        );

        return $categoryData === false ? null : $this->hydrateCategory($categoryData);
    }

    public function update(Category $category): bool
    {
        try {
            $this->connection->executeStatement(
                'UPDATE categories SET name = ?, reference = ?, active = ?, updated_at = UTC_TIMESTAMP(6)
                 WHERE id = ? AND deleted_at IS NULL
                 AND (BINARY name <> BINARY ? OR BINARY reference <> BINARY ? OR active <> ?)',
                [
                    $category->categoryName()->value(),
                    $category->categoryReference()->value(),
                    (int) $category->isActive(),
                    $category->categoryId()->value(),
                    $category->categoryName()->value(),
                    $category->categoryReference()->value(),
                    (int) $category->isActive(),
                ],
            );
        } catch (UniqueConstraintViolationException $exception) {
            if ($this->getByReference($category->categoryReference()) !== null) {
                throw new CategoryAlreadyExistByReferenceException($category->categoryReference());
            }

            throw $exception;
        }

        return $this->getById($category->categoryId()) !== null;
    }

    public function getByReference(CategoryReference $categoryReference): ?Category
    {
        $categoryData = $this->connection->fetchAssociative(
            'SELECT * FROM categories WHERE active_reference = ?',
            [$categoryReference->value()]
        );

        return $categoryData === false ? null : $this->hydrateCategory($categoryData);
    }

    public function getByIdForUpdate(CategoryId $categoryId): ?Category
    {
        $categoryData = $this->connection->fetchAssociative(
            'SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [$categoryId->value()],
        );

        return $categoryData === false ? null : $this->hydrateCategory($categoryData);
    }

    public function getByReferenceForUpdate(CategoryReference $categoryReference): ?Category
    {
        $categoryData = $this->connection->fetchAssociative(
            'SELECT * FROM categories WHERE active_reference = ? FOR UPDATE',
            [$categoryReference->value()],
        );

        return $categoryData === false ? null : $this->hydrateCategory($categoryData);
    }

    public function delete(Category $category): void
    {
        if (!$category->isDeleted()) {
            throw new \LogicException('Only a category marked as deleted by Category::delete() can be deleted.');
        }

        $this->connection->executeStatement(
            'UPDATE categories SET deleted_at = UTC_TIMESTAMP(6), updated_at = UTC_TIMESTAMP(6) WHERE id = ? AND deleted_at IS NULL',
            [$category->categoryId()->value()],
        );
    }

    /** @param array<string, mixed> $categoryData */
    private function hydrateCategory(array $categoryData): Category
    {
        $categoryId = $categoryData['id'] ?? null;
        $categoryName = $categoryData['name'] ?? null;
        $categoryReference = $categoryData['reference'] ?? null;
        $categoryActive = $categoryData['active'] ?? null;
        $createdAt = $categoryData['created_at'] ?? null;

        if (
            !is_string($categoryId)
            || !is_string($categoryName)
            || !is_string($categoryReference)
            || (!is_int($categoryActive) && !is_string($categoryActive))
            || !is_string($createdAt)
        ) {
            throw new \UnexpectedValueException('The category row has an invalid shape.');
        }

        return Category::create(
            new CategoryId($categoryId),
            new CategoryName($categoryName),
            new CategoryReference($categoryReference),
            new CategoryActive((bool) $categoryActive),
            new CategoryCreatedAt(new \DateTimeImmutable($createdAt, new \DateTimeZone('UTC'))),
        );
    }
}
