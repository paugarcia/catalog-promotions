<?php

declare(strict_types=1);

namespace App\Tests\Product\Application\Commands;

use App\Tests\Shared\TestInfrastructure\CatalogTest;
use App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Application\Commands\CreateProduct\CreateProductApplicationService;
use Catalog\Product\Application\Commands\CreateProduct\CreateProductCommand;
use Catalog\Product\Application\Commands\CreateProduct\CreateProductCommandHandler;
use Catalog\Product\Application\Commands\CreateProduct\ProductAlreadyCreatedException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;

final class CreateProductBehaviourTest extends CatalogTest
{
    private const string CATEGORY_ID = '20000000-0000-4000-8000-000000000001';

    public function testCreatesProductInActiveCategory(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->expects(self::once())->method('getById')->willReturn(null);
        $productRepository->expects(self::once())->method('save')->with(self::callback(
            static fn (Product $savedProduct): bool => $savedProduct->equals($product)
        ));
        $handler = new CreateProductCommandHandler($this->createService($productRepository, $this->createCategoryRepository(true)));

        $handler->handle(new CreateProductCommand(
            $product->productId()->value(),
            $product->productSku()->value(),
            $product->productName()->value(),
            'boots',
            $product->productPrice()->value(),
        ));
    }

    public function testIdenticalRetryIsReportedEvenWhenCategoryIsInactive(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn($product);
        $productRepository->expects(self::never())->method('save');
        $categoryRepository = $this->createCategoryRepository(false);
        $categoryRepository->expects(self::never())->method('getByReferenceForUpdate');

        $this->expectException(ProductAlreadyCreatedException::class);
        $this->expectExceptionMessage(ProductAlreadyCreatedException::MESSAGE);
        $this->create($this->createService($productRepository, $categoryRepository), $product, 'boots');
    }

    public function testExistingIdWithDifferentDataIsAConflict(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn(
            $product->update(new ProductName('Different name'), $product->categoryId(), $product->productPrice())
        );
        $productRepository->expects(self::never())->method('save');

        $this->expectException(ProductAlreadyExistByIdException::class);
        $this->create($this->createService($productRepository, $this->createCategoryRepository(true)), $product, 'boots');
    }

    public function testExistingIdWithUnresolvableReferenceIsAConflict(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn($product);
        $productRepository->expects(self::never())->method('save');

        $this->expectException(ProductAlreadyExistByIdException::class);
        $this->create($this->createService($productRepository, $this->createCategoryRepository(true)), $product, 'renamed');
    }

    public function testConcurrentIdenticalCreationIsReportedAsAlreadyCreated(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturnOnConsecutiveCalls(null, $product);
        $productRepository->method('save')->willThrowException(new ProductAlreadyExistByIdException($product->productId()));

        $this->expectException(ProductAlreadyCreatedException::class);
        $this->create($this->createService($productRepository, $this->createCategoryRepository(true)), $product, 'boots');
    }

    public function testDeletedIdConflictRemainsAConflict(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn(null);
        $productRepository->method('save')->willThrowException(new ProductAlreadyExistByIdException($product->productId()));

        $this->expectException(ProductAlreadyExistByIdException::class);
        $this->create($this->createService($productRepository, $this->createCategoryRepository(true)), $product, 'boots');
    }

    public function testSkuConflictIsReported(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn(null);
        $productRepository->method('save')->willThrowException(new ProductAlreadyExistBySkuException($product->productSku()));

        $this->expectException(ProductAlreadyExistBySkuException::class);
        $this->create($this->createService($productRepository, $this->createCategoryRepository(true)), $product, 'boots');
    }

    public function testUnknownCategoryIsRejected(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn(null);
        $productRepository->expects(self::never())->method('save');

        $this->expectException(CategoryNotFoundException::class);
        $this->expectExceptionMessage(sprintf(CategoryNotFoundException::MESSAGE_TEMPLATE, 'unknown'));
        $this->create($this->createService($productRepository, $this->createCategoryRepository(true)), $this->createProduct(), 'unknown');
    }

    public function testInactiveCategoryIsRejected(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getById')->willReturn(null);
        $productRepository->expects(self::never())->method('save');

        $this->expectException(InactiveCategoryException::class);
        $this->create($this->createService($productRepository, $this->createCategoryRepository(false)), $this->createProduct(), 'boots');
    }

    private function create(CreateProductApplicationService $service, Product $product, string $categoryReference): void
    {
        $service->create(
            $product->productId(),
            $product->productSku(),
            $product->productName(),
            new CategoryReference($categoryReference),
            $product->productPrice(),
        );
    }

    private function createService(ProductRepository $productRepository, CategoryRepository $categoryRepository): CreateProductApplicationService
    {
        return new CreateProductApplicationService($productRepository, $categoryRepository, new ImmediateTransactionManager());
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

    private function createCategoryRepository(bool $active): CategoryRepository&\PHPUnit\Framework\MockObject\MockObject
    {
        $findCategory = static fn (CategoryReference $reference): ?Category => $reference->value() === 'boots'
            ? Category::create(new CategoryId(self::CATEGORY_ID), new CategoryName('Boots'), new CategoryReference('boots'), new CategoryActive($active))
            : null;
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByReference')->willReturnCallback($findCategory);
        $categoryRepository->method('getByReferenceForUpdate')->willReturnCallback($findCategory);

        return $categoryRepository;
    }
}
