<?php

declare(strict_types=1);

namespace App\Tests\Product\Domain;

use Catalog\Product\Domain\Product;

use Catalog\Product\Domain\Exceptions\InvalidProductSkuException;
use Catalog\Product\Domain\Exceptions\InvalidProductNameException;
use Catalog\Product\Domain\Exceptions\InvalidProductCategoryException;
use Catalog\Product\Domain\Exceptions\InvalidProductPriceException;
use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;

use App\Tests\Shared\TestInfrastructure\CatalogTest;

class ProductTest extends CatalogTest
{
    public function testProductShouldBeCreated(): void
    {
        $productId = $this->faker->uuid();
        $productSku = $this->faker->numerify('sku-####');
        $name = $this->faker->company();
        $category = $this->faker->company();
        $price = $this->faker->numberBetween(1, 99);

        $product = new Product(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($name),
            new ProductCategory($category),
            new ProductPrice($price)
        );

        $this->assertInstanceOf(Product::class, $product);

        $this->assertEquals($productId, $product->productId()->value());
        $this->assertEquals($productSku, $product->productSku()->value());
        $this->assertEquals($name, $product->productName()->value());
        $this->assertEquals($category, $product->productCategory()->value());
        $this->assertEquals($price, $product->productPrice()->value());
    }

    public function testProductWithoutSkuShouldNotBeCreated(): void
    {
        $productId = $this->faker->uuid();
        $productSku = "";
        $name = $this->faker->company();
        $category = $this->faker->company();
        $price = $this->faker->numberBetween(1, 99);

        $this->expectException(InvalidProductSkuException::class);

        self::assertInstanceOf(Product::class, new Product(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($name),
            new ProductCategory($category),
            new ProductPrice($price)
        ));
    }

    public function testProductWithoutNameShouldNotBeCreated(): void
    {
        $productId = $this->faker->uuid();
        $productSku = $this->faker->numerify('sku-####');
        $name = "";
        $category = $this->faker->company();
        $price = $this->faker->numberBetween(1, 99);

        $this->expectException(InvalidProductNameException::class);

        self::assertInstanceOf(Product::class, new Product(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($name),
            new ProductCategory($category),
            new ProductPrice($price)
        ));
    }

    public function testProductWithoutCategoryShouldNotBeCreated(): void
    {
        $productId = $this->faker->uuid();
        $productSku = $this->faker->numerify('sku-####');
        $name = $this->faker->company();
        $category = "";
        $price = $this->faker->numberBetween(1, 99);

        $this->expectException(InvalidProductCategoryException::class);

        self::assertInstanceOf(Product::class, new Product(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($name),
            new ProductCategory($category),
            new ProductPrice($price)
        ));
    }

    public function testProductWithPriceLessThan0ShouldNotBeCreated(): void
    {
        $productId = $this->faker->uuid();
        $productSku = $this->faker->numerify('sku-####');
        $name = $this->faker->company();
        $category = $this->faker->company();
        $price = $this->faker->numberBetween(-1, -100);

        $this->expectException(InvalidProductPriceException::class);

        self::assertInstanceOf(Product::class, new Product(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($name),
            new ProductCategory($category),
            new ProductPrice($price)
        ));
    }

    public function testProductWithInvalidIdShouldNotBeCreated(): void
    {
        $this->expectException(InvalidUuidException::class);

        new ProductId('not-a-uuid');
    }
}
