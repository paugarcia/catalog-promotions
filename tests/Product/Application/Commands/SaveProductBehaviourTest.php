<?php

declare(strict_types=1);

namespace App\Tests\Product\Application\Commands;

use App\Tests\Shared\TestInfrastructure\CatalogTest;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Application\Commands\SaveProduct\SaveProductApplicationService;
use Catalog\Product\Application\Commands\SaveProduct\SaveProductCommand;
use Catalog\Product\Application\Commands\SaveProduct\SaveProductCommandHandler;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;

final class SaveProductBehaviourTest extends CatalogTest
{
    private const CATEGORY_ID = '20000000-0000-4000-8000-000000000001';

    public function testProductShouldBeSaved(): void
    {
        $productId = $this->faker->uuid();
        $productSku = $this->faker->numerify('sku-####');
        $name = $this->faker->company();
        $price = $this->faker->numberBetween(1, 99);
        $product = Product::create(
            new ProductId($productId),
            new ProductSku($productSku),
            new ProductName($name),
            new CategoryId(self::CATEGORY_ID),
            new ProductPrice($price),
        );
        $productRepository = $this->createMock(ProductRepository::class);
        $command = new SaveProductCommand($productId, $productSku, $name, 'boots', $price);
        $commandHandler = new SaveProductCommandHandler(
            new SaveProductApplicationService($productRepository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager())
        );

        $productRepository->expects(self::once())->method('getById');
        $productRepository->expects(self::once())->method('getBySku');
        $productRepository->expects(self::once())->method('save')->with(self::equalTo($product));

        $commandHandler->handle($command);
    }

    public function testSavingTheSameProductTwiceShouldFail(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $service = new SaveProductApplicationService($productRepository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager());

        $productRepository->expects(self::once())
            ->method('getById')
            ->with($product->productId())
            ->willReturn($product);
        $productRepository->expects(self::never())->method('getBySku');
        $productRepository->expects(self::never())->method('save');

        $this->expectException(ProductAlreadyExistByIdException::class);
        $service->save(
            $product->productId(),
            $product->productSku(),
            $product->productName(),
            new CategoryReference('boots'),
            $product->productPrice(),
        );
    }

    public function testProductWithExistingIdAndDifferentDataShouldNotBeSaved(): void
    {
        $product = $this->createProduct();
        $existingProduct = Product::create(
            $product->productId(),
            $product->productSku(),
            new ProductName('Different product name'),
            $product->categoryId(),
            $product->productPrice(),
        );
        $productRepository = $this->createMock(ProductRepository::class);
        $service = new SaveProductApplicationService($productRepository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager());

        $productRepository->method('getById')->willReturn($existingProduct);
        $productRepository->expects(self::never())->method('getBySku');
        $productRepository->expects(self::never())->method('save');

        $this->expectException(ProductAlreadyExistByIdException::class);
        $service->save(
            $product->productId(),
            $product->productSku(),
            $product->productName(),
            new CategoryReference('boots'),
            $product->productPrice(),
        );
    }

    public function testProductWithExistingSkuShouldNotBeSaved(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $service = new SaveProductApplicationService($productRepository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager());

        $productRepository->method('getById')->willReturn(null);
        $productRepository->method('getBySku')->willReturn($product);
        $productRepository->expects(self::never())->method('save');

        $this->expectException(ProductAlreadyExistBySkuException::class);
        $service->save(
            new ProductId($this->faker->uuid()),
            $product->productSku(),
            $product->productName(),
            new CategoryReference('boots'),
            $product->productPrice(),
        );
    }

    public function testProductWithUnknownCategoryShouldNotBeSaved(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn(null);
        $productRepository->method('getBySku')->willReturn(null);
        $productRepository->expects(self::never())->method('save');
        $service = new SaveProductApplicationService($productRepository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager());

        $this->expectException(CategoryNotFoundException::class);
        $this->expectExceptionMessage(sprintf(CategoryNotFoundException::MESSAGE_TEMPLATE, 'unknown-category'));
        $service->save(
            new ProductId($this->faker->uuid()),
            new ProductSku($this->faker->numerify('sku-####')),
            new ProductName($this->faker->company()),
            new CategoryReference('unknown-category'),
            new ProductPrice(5),
        );
    }

    public function testProductWithInactiveCategoryShouldNotBeSaved(): void
    {
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByReferenceForUpdate')->willReturn(Category::create(
            new CategoryId(self::CATEGORY_ID),
            new CategoryName('boots'),
            new CategoryReference('boots'),
            new CategoryActive(false),
        ));
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->expects(self::never())->method('save');

        $this->expectException(InactiveCategoryException::class);
        (new SaveProductApplicationService($productRepository, $categoryRepository, new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager()))->save(
            new ProductId($this->faker->uuid()),
            new ProductSku('inactive-category-sku'),
            new ProductName('Product'),
            new CategoryReference('boots'),
            new ProductPrice(5),
        );
    }

    private function createProduct(): Product
    {
        return Product::create(
            new ProductId($this->faker->uuid()),
            new ProductSku($this->faker->numerify('sku-####')),
            new ProductName($this->faker->company()),
            new CategoryId(self::CATEGORY_ID),
            new ProductPrice($this->faker->numberBetween(1, 99)),
        );
    }

    private function createCategoryRepository(): CategoryRepository
    {
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByReferenceForUpdate')->willReturnCallback(
            fn (CategoryReference $reference): ?Category => $reference->value() === 'boots'
                ? Category::create(
                    new CategoryId(self::CATEGORY_ID),
                    new CategoryName('boots'),
                    new CategoryReference('boots'),
                    new CategoryActive(true),
                )
                : null
        );

        return $categoryRepository;
    }
}
