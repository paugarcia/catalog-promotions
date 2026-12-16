<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Doctrine;

use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductCreatedAt;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class ProductDoctrineRepository implements ProductRepository
{
    public function __construct(private Connection $connection)
    {
    }

    /** @return array<string, Product> */
    public function getAll(): array
    {
        return $this->hydrateProductsBySku(
            $this->connection->fetchAllAssociative('SELECT * FROM products WHERE deleted_at IS NULL ORDER BY sku')
        );
    }

    public function save(Product $product): void
    {
        $productCreatedAt = $product->createdAt()->toMicrosecondString();

        try {
            $this->connection->insert('products', [
                'id' => $product->productId()->value(),
                'sku' => $product->productSku()->value(),
                'name' => $product->productName()->value(),
                'category_id' => $product->categoryId()->value(),
                'price' => $product->productPrice()->value(),
                'created_at' => $productCreatedAt,
                'updated_at' => $productCreatedAt,
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($this->connection->fetchOne('SELECT 1 FROM products WHERE id = ? FOR SHARE', [$product->productId()->value()]) !== false) {
                throw new ProductAlreadyExistByIdException($product->productId());
            }

            if ($this->connection->fetchOne('SELECT 1 FROM products WHERE active_sku = ? FOR SHARE', [$product->productSku()->value()]) !== false) {
                throw new ProductAlreadyExistBySkuException($product->productSku());
            }

            throw $exception;
        }
    }

    public function updateIfNotDeleted(Product $product): bool
    {
        $this->connection->executeStatement(
            'UPDATE products SET name = ?, category_id = ?, price = ?, updated_at = UTC_TIMESTAMP(6)
             WHERE id = ? AND deleted_at IS NULL
             AND (BINARY name <> BINARY ? OR BINARY category_id <> BINARY ? OR price <> ?)',
            [
                $product->productName()->value(),
                $product->categoryId()->value(),
                $product->productPrice()->value(),
                $product->productId()->value(),
                $product->productName()->value(),
                $product->categoryId()->value(),
                $product->productPrice()->value(),
            ],
        );

        return $this->getById($product->productId()) !== null;
    }

    public function getById(ProductId $productId): ?Product
    {
        $productData = $this->connection->fetchAssociative(
            'SELECT * FROM products WHERE id = ? AND deleted_at IS NULL',
            [$productId->value()]
        );

        return $productData === false ? null : $this->hydrateProduct($productData);
    }

    public function getByIdForUpdate(ProductId $productId): ?Product
    {
        $productData = $this->connection->fetchAssociative(
            'SELECT * FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
            [$productId->value()]
        );

        return $productData === false ? null : $this->hydrateProduct($productData);
    }

    public function getBySku(ProductSku $productSku): ?Product
    {
        $productData = $this->connection->fetchAssociative(
            'SELECT * FROM products WHERE active_sku = ?',
            [$productSku->value()]
        );

        return $productData === false ? null : $this->hydrateProduct($productData);
    }

    /** @return array<string, Product> */
    public function getByCategoryId(CategoryId $categoryId): array
    {
        return $this->hydrateProductsBySku(
            $this->connection->fetchAllAssociative(
                'SELECT * FROM products WHERE category_id = ? AND deleted_at IS NULL ORDER BY sku',
                [$categoryId->value()]
            )
        );
    }

    public function delete(ProductId $productId): void
    {
        $this->connection->executeStatement(
            'UPDATE products SET deleted_at = UTC_TIMESTAMP(6), updated_at = UTC_TIMESTAMP(6) WHERE id = ? AND deleted_at IS NULL',
            [$productId->value()],
        );
    }

    /**
     * @param list<array<string, mixed>> $productRows
     * @return array<string, Product>
     */
    private function hydrateProductsBySku(array $productRows): array
    {
        $products = [];

        foreach ($productRows as $productData) {
            $product = $this->hydrateProduct($productData);
            $products[$product->productSku()->value()] = $product;
        }

        return $products;
    }

    /** @param array<string, mixed> $productData */
    private function hydrateProduct(array $productData): Product
    {
        $productId = $productData['id'] ?? null;
        $productSku = $productData['sku'] ?? null;
        $productName = $productData['name'] ?? null;
        $categoryId = $productData['category_id'] ?? null;
        $price = $productData['price'] ?? null;
        $createdAt = $productData['created_at'] ?? null;

        if (
            !is_string($productId)
            || !is_string($productSku)
            || !is_string($productName)
            || !is_string($categoryId)
            || (!is_int($price) && (!is_string($price) || !ctype_digit($price)))
            || !is_string($createdAt)
        ) {
            throw new \UnexpectedValueException('The product row has an invalid shape.');
        }

        return Product::create(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($productName),
            new CategoryId($categoryId),
            new ProductPrice((int) $price),
            new ProductCreatedAt(new \DateTimeImmutable($createdAt, new \DateTimeZone('UTC'))),
        );
    }
}
