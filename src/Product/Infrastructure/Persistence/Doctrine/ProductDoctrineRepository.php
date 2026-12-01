<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Doctrine;

use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final readonly class ProductDoctrineRepository implements ProductRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function getAll(): array
    {
        $products = [];

        foreach ($this->connection->fetchAllAssociative('SELECT * FROM products ORDER BY sku') as $productData) {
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
                'category' => $product->productCategory()->value(),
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

    public function getBySku(ProductSku $sku): ?Product
    {
        $productData = $this->connection->fetchAssociative(
            'SELECT * FROM products WHERE sku = ?',
            [$sku->value()]
        );

        return $productData === false ? null : $this->hydrateProduct($productData);
    }

    public function getByProductCategory(ProductCategory $category): array
    {
        $products = [];

        foreach (
            $this->connection->fetchAllAssociative(
                'SELECT * FROM products WHERE category = ? ORDER BY sku',
                [$category->value()]
            ) as $productData
        ) {
            $product = $this->hydrateProduct($productData);
            $products[$product->productSku()->value()] = $product;
        }

        return $products;
    }

    /**
     * @param array{id: string, sku: string, name: string, category: string, price: int|string} $productData
     */
    private function hydrateProduct(array $productData): Product
    {
        return Product::create(
            new ProductId($productData['id']),
            new ProductSku($productData['sku']),
            new ProductName($productData['name']),
            new ProductCategory($productData['category']),
            new ProductPrice((int) $productData['price'])
        );
    }
}
