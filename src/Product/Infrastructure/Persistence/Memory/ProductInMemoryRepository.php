<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Memory;

use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Category\Domain\ValueObjects\CategoryId;

final class ProductInMemoryRepository implements ProductRepository
{
    /**
     * @var array<string, array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     categoryId: string,
     *     price: int
     * }>
     */
    private array $products = [
        '000001' => [
            'productId' => '10000000-0000-4000-8000-000000000001',
            'sku' => '000001',
            'name' => 'BV Lean leather ankle boots',
            'categoryId' => '20000000-0000-4000-8000-000000000001',
            'price' => 89000,
        ],
        '000002' => [
            'productId' => '10000000-0000-4000-8000-000000000002',
            'sku' => '000002',
            'name' => 'BV Lean leather ankle boots',
            'categoryId' => '20000000-0000-4000-8000-000000000001',
            'price' => 99000,
        ],
        '000003' => [
            'productId' => '10000000-0000-4000-8000-000000000003',
            'sku' => '000003',
            'name' => 'Ashlington leather ankle boots',
            'categoryId' => '20000000-0000-4000-8000-000000000001',
            'price' => 89000,
        ],
        '000004' => [
            'productId' => '10000000-0000-4000-8000-000000000004',
            'sku' => '000004',
            'name' => 'Naima embellished suede sandals',
            'categoryId' => '20000000-0000-4000-8000-000000000002',
            'price' => 79500,
        ],
        '000005' => [
            'productId' => '10000000-0000-4000-8000-000000000005',
            'sku' => '000005',
            'name' => 'Nathane leather sneakers',
            'categoryId' => '20000000-0000-4000-8000-000000000003',
            'price' => 59000,
        ],
    ];

    /** @return array<string, Product> */
    public function getAll(): array
    {
        $productsList = [];

        foreach ($this->products as $product) {
            $productsList[$product['sku']] = Product::create(
                new ProductId($product['productId']),
                new ProductSku($product['sku']),
                new ProductName($product['name']),
                new CategoryId($product['categoryId']),
                new ProductPrice($product['price'])
            );
        }

        return $productsList;
    }

    public function save(Product $product): void
    {
        $this->products[$product->productSku()->value()] = [
            'productId' => $product->productId()->value(),
            'sku' => $product->productSku()->value(),
            'name' => $product->productName()->value(),
            'categoryId' => $product->categoryId()->value(),
            'price' => $product->productPrice()->value()
        ];
    }

    public function getById(ProductId $productId): ?Product
    {
        foreach ($this->products as $product) {
            if ($productId->value() === $product['productId']) {
                return Product::create(
                    new ProductId($product['productId']),
                    new ProductSku($product['sku']),
                    new ProductName($product['name']),
                    new CategoryId($product['categoryId']),
                    new ProductPrice($product['price'])
                );
            }
        }

        return null;
    }

    public function getBySku(ProductSku $productSku): ?Product
    {
        $product = null;

        if (!empty($this->products[$productSku->value()])){
            $product = Product::create(
                new ProductId($this->products[$productSku->value()]['productId']),
                new ProductSku($this->products[$productSku->value()]['sku']),
                new ProductName($this->products[$productSku->value()]['name']),
                new CategoryId($this->products[$productSku->value()]['categoryId']),
                new ProductPrice($this->products[$productSku->value()]['price'])
            );
        }

        return $product;
    }
    /** @return array<string, Product> */
    public function getByCategoryId(CategoryId $categoryId): array
    {
        $productsList = [];

        foreach ($this->products as $product) {
            if ($categoryId->value() === $product['categoryId']) {
                $productsList[$product['sku']] = Product::create(
                    new ProductId($product['productId']),
                    new ProductSku($product['sku']),
                    new ProductName($product['name']),
                    new CategoryId($product['categoryId']),
                    new ProductPrice($product['price'])
                );
            }
        }

        return $productsList;
    }
}
