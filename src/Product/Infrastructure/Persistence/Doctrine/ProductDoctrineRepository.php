<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Doctrine;

use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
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
        $products = [];

        foreach (
            $this->connection->fetchAllAssociative(
                'SELECT products.* FROM products ORDER BY sku'
            ) as $productData
        ) {
            $product = $this->hydrateProduct($productData);
            $products[$product->productSku()->value()] = $product;
        }

        return $products;
    }

    public function save(Product $product): void
    {
        try {
            $this->connection->insert('products', [
                'id' => $product->productId()->value(),
                'sku' => $product->productSku()->value(),
                'name' => $product->productName()->value(),
                'category_id' => $product->categoryId()->value(),
                'price' => $product->productPrice()->value(),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            if ($this->getById($product->productId()) !== null) {
                throw new ProductAlreadyExistByIdException($product->productId());
            }

            if ($this->getBySku($product->productSku()) !== null) {
                throw new ProductAlreadyExistBySkuException($product->productSku());
            }

            throw $exception;
        }
    }

    public function getById(ProductId $productId): ?Product
    {
        $productData = $this->connection->fetchAssociative(
            'SELECT * FROM products WHERE id = ?',
            [$productId->value()]
        );

        return $productData === false ? null : $this->hydrateProduct($productData);
    }

    public function getBySku(ProductSku $productSku): ?Product
    {
        $productData = $this->connection->fetchAssociative(
            'SELECT * FROM products WHERE sku = ?',
            [$productSku->value()]
        );

        return $productData === false ? null : $this->hydrateProduct($productData);
    }

    /** @return array<string, Product> */
    public function getByCategoryId(CategoryId $categoryId): array
    {
        $products = [];

        foreach (
            $this->connection->fetchAllAssociative(
                'SELECT * FROM products WHERE category_id = ? ORDER BY sku',
                [$categoryId->value()]
            ) as $productData
        ) {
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

        if (
            !is_string($productId)
            || !is_string($productSku)
            || !is_string($productName)
            || !is_string($categoryId)
            || (!is_int($price) && (!is_string($price) || !ctype_digit($price)))
        ) {
            throw new \UnexpectedValueException('The product row has an invalid shape.');
        }

        return Product::create(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($productName),
            new CategoryId($categoryId),
            new ProductPrice((int) $price)
        );
    }
}
