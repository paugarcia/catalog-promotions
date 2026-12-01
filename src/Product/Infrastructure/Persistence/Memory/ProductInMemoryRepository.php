<?php

declare(strict_types=1);

namespace Catalog\Product\Infrastructure\Persistence\Memory;

use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;

final class ProductInMemoryRepository implements ProductRepository
{
    /**
     * @var array<string, array{
     *     productId: string,
     *     sku: string,
     *     name: string,
     *     category: string,
     *     price: int
     * }>
     */
    private array $products = [
        '000001' => [
            'productId' => '10000000-0000-4000-8000-000000000001',
            'sku' => '000001',
            'name' => 'BV Lean leather ankle boots',
            'category' => 'boots',
            'price' => 89000,
        ],
        '000002' => [
            'productId' => '10000000-0000-4000-8000-000000000002',
            'sku' => '000002',
            'name' => 'BV Lean leather ankle boots',
            'category' => 'boots',
            'price' => 99000,
        ],
        '000003' => [
            'productId' => '10000000-0000-4000-8000-000000000003',
            'sku' => '000003',
            'name' => 'Ashlington leather ankle boots',
            'category' => 'boots',
            'price' => 89000,
        ],
        '000004' => [
            'productId' => '10000000-0000-4000-8000-000000000004',
            'sku' => '000004',
            'name' => 'Naima embellished suede sandals',
            'category' => 'sandals',
            'price' => 79500,
        ],
        '000005' => [
            'productId' => '10000000-0000-4000-8000-000000000005',
            'sku' => '000005',
            'name' => 'Nathane leather sneakers',
            'category' => 'sneakers',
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
                new ProductCategory($product['category']),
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
            'category' => $product->productCategory()->value(),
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
                    new ProductCategory($product['category']),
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
                new ProductCategory($this->products[$productSku->value()]['category']),
                new ProductPrice($this->products[$productSku->value()]['price'])
            );
        }

        return $product;
    }
    /** @return array<string, Product> */
    public function getByProductCategory(ProductCategory $category): array
    {
        $productsList = [];

        foreach ($this->products as $product) {
            if($category->value() === $product['category']){
                $productsList[$product['sku']] = Product::create(
                    new ProductId($product['productId']),
                    new ProductSku($product['sku']),
                    new ProductName($product['name']),
                    new ProductCategory($product['category']),
                    new ProductPrice($product['price'])
                );
            }
        }

        return $productsList;
    }
}
