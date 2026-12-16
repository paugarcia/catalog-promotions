<?php

declare(strict_types=1);

namespace App\Tests\Product\Domain;

use App\Tests\Shared\TestInfrastructure\CatalogTest;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Product\Domain\Exceptions\InvalidDiscountPercentageException;
use Catalog\Product\Domain\Exceptions\InvalidProductNameException;
use Catalog\Product\Domain\Exceptions\InvalidProductPriceException;
use Catalog\Product\Domain\Exceptions\InvalidProductPriceDiscountPercentageException;
use Catalog\Product\Domain\Exceptions\InvalidProductSkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductPriceDiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;

final class ProductTest extends CatalogTest
{
    public function testProductShouldBeCreated(): void
    {
        $productId = $this->faker->uuid();
        $productSku = $this->faker->numerify('sku-####');
        $name = $this->faker->company();
        $categoryId = $this->faker->uuid();
        $price = $this->faker->numberBetween(1, 99);

        $product = Product::create(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($name),
            new CategoryId($categoryId),
            new ProductPrice($price)
        );

        self::assertInstanceOf(Product::class, $product);
        self::assertSame($productId, $product->productId()->value());
        self::assertSame($productSku, $product->productSku()->value());
        self::assertSame($name, $product->productName()->value());
        self::assertSame($categoryId, $product->categoryId()->value());
        self::assertSame($price, $product->productPrice()->value());
    }

    public function testProductWithoutSkuShouldNotBeCreated(): void
    {
        $this->expectException(InvalidProductSkuException::class);

        self::assertInstanceOf(Product::class, Product::create(
            new ProductId($this->faker->uuid()),
            new ProductSku(''),
            new ProductName($this->faker->company()),
            new CategoryId($this->faker->uuid()),
            new ProductPrice(5)
        ));
    }

    public function testProductWithoutNameShouldNotBeCreated(): void
    {
        $this->expectException(InvalidProductNameException::class);

        self::assertInstanceOf(Product::class, Product::create(
            new ProductId($this->faker->uuid()),
            new ProductSku($this->faker->numerify('sku-####')),
            new ProductName(''),
            new CategoryId($this->faker->uuid()),
            new ProductPrice(5)
        ));
    }

    public function testProductWithInvalidCategoryIdShouldNotBeCreated(): void
    {
        $this->expectException(InvalidUuidException::class);

        new CategoryId('');
    }

    public function testProductWithPriceLessThanZeroShouldNotBeCreated(): void
    {
        $this->expectException(InvalidProductPriceException::class);

        self::assertInstanceOf(Product::class, Product::create(
            new ProductId($this->faker->uuid()),
            new ProductSku($this->faker->numerify('sku-####')),
            new ProductName($this->faker->company()),
            new CategoryId($this->faker->uuid()),
            new ProductPrice(-1)
        ));
    }

    public function testProductWithInvalidIdShouldNotBeCreated(): void
    {
        $this->expectException(InvalidUuidException::class);

        new ProductId('not-a-uuid');
    }

    public function testDiscountPercentageReturnsItsValueAndStringRepresentation(): void
    {
        $discountPercentage = new DiscountPercentage(12);

        self::assertSame(12, $discountPercentage->value());
        self::assertSame('12%', (string) $discountPercentage);
    }

    public function testDiscountPercentageOutsideRangeShouldNotBeCreated(): void
    {
        $this->expectException(InvalidDiscountPercentageException::class);

        new DiscountPercentage(0);
    }

    public function testProductPriceDiscountPercentageReturnsItsValue(): void
    {
        $discountPercentage = new ProductPriceDiscountPercentage('12%');

        self::assertSame('12%', $discountPercentage->value());
    }

    public function testProductPriceDiscountPercentageWithoutPercentSuffixShouldNotBeCreated(): void
    {
        $this->expectException(InvalidProductPriceDiscountPercentageException::class);

        new ProductPriceDiscountPercentage('12');
    }
}
