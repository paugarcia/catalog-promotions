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
use Catalog\Product\Application\Commands\DeleteProduct\DeleteProductApplicationService;
use Catalog\Product\Application\Commands\DeleteProduct\DeleteProductCommand;
use Catalog\Product\Application\Commands\DeleteProduct\DeleteProductCommandHandler;
use Catalog\Product\Application\Commands\UpdateProduct\UpdateProductApplicationService;
use Catalog\Product\Application\Commands\UpdateProduct\UpdateProductCommand;
use Catalog\Product\Application\Commands\UpdateProduct\UpdateProductCommandHandler;
use Catalog\Product\Domain\Exceptions\ProductNotFoundByIdException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;

final class UpdateProductBehaviourTest extends CatalogTest
{
    private const string PRODUCT_ID = '10000000-0000-4000-8000-000000000042';
    private const string CURRENT_CATEGORY_ID = '20000000-0000-4000-8000-000000000001';
    private const string ACTIVE_CATEGORY_ID = '20000000-0000-4000-8000-000000000002';
    private const string INACTIVE_CATEGORY_ID = '20000000-0000-4000-8000-000000000003';

    public function testUpdatesSuppliedFieldsAndKeepsOmittedOnes(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn($product);
        $productRepository->expects(self::once())->method('updateIfNotDeleted')->with(self::callback(
            static fn (Product $updated): bool => $updated->productName()->value() === 'Renamed'
                && $updated->categoryId()->value() === self::ACTIVE_CATEGORY_ID
                && $updated->productPrice()->value() === $product->productPrice()->value()
                && $updated->productSku()->value() === $product->productSku()->value()
                && $updated->createdAt() === $product->createdAt()
        ))->willReturn(true);

        (new UpdateProductCommandHandler($this->createService($productRepository)))
            ->handle(new UpdateProductCommand(self::PRODUCT_ID, 'Renamed', 'active', null));
    }

    public function testKeepingCurrentInactiveCategoryIsAllowed(): void
    {
        $product = $this->createProduct();
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn($product);
        $productRepository->expects(self::once())->method('updateIfNotDeleted')->with(self::callback(
            static fn (Product $updated): bool => $updated->categoryId()->value() === self::CURRENT_CATEGORY_ID
                && $updated->productPrice()->value() === 500
        ))->willReturn(true);

        $this->createService($productRepository)->update(self::PRODUCT_ID, null, 'current', 500);
    }

    public function testMovingToInactiveCategoryIsRejected(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn($this->createProduct());
        $productRepository->expects(self::never())->method('updateIfNotDeleted');

        $this->expectException(InactiveCategoryException::class);
        $this->createService($productRepository)->update(self::PRODUCT_ID, null, 'inactive', null);
    }

    public function testMovingToMissingCategoryIsRejected(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn($this->createProduct());
        $productRepository->expects(self::never())->method('updateIfNotDeleted');

        $this->expectException(CategoryNotFoundException::class);
        $this->createService($productRepository)->update(self::PRODUCT_ID, null, 'missing', null);
    }

    public function testMissingProductIsNotFound(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn(null);

        $this->expectException(ProductNotFoundByIdException::class);
        $this->expectExceptionMessage(sprintf(ProductNotFoundByIdException::MESSAGE_TEMPLATE, self::PRODUCT_ID));
        $this->createService($productRepository)->update(self::PRODUCT_ID, 'Renamed', null, null);
    }

    public function testProductDeletedDuringUpdateIsNotFound(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn($this->createProduct());
        $productRepository->method('updateIfNotDeleted')->willReturn(false);

        $this->expectException(ProductNotFoundByIdException::class);
        $this->createService($productRepository)->update(self::PRODUCT_ID, 'Renamed', null, null);
    }

    public function testUpdateWithoutFieldsIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->createService($this->createMock(ProductRepository::class))->update(self::PRODUCT_ID, null, null, null);
    }

    public function testDeletesExistingProduct(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn($this->createProduct());
        $productRepository->expects(self::once())->method('delete')->with(self::callback(
            static fn (ProductId $productId): bool => $productId->value() === self::PRODUCT_ID
        ));

        (new DeleteProductCommandHandler(new DeleteProductApplicationService($productRepository, new ImmediateTransactionManager())))
            ->handle(new DeleteProductCommand(self::PRODUCT_ID));
    }

    public function testDeletingMissingProductIsNotFound(): void
    {
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByIdForUpdate')->willReturn(null);
        $productRepository->expects(self::never())->method('delete');

        $this->expectException(ProductNotFoundByIdException::class);
        (new DeleteProductApplicationService($productRepository, new ImmediateTransactionManager()))->delete(self::PRODUCT_ID);
    }

    private function createService(ProductRepository $productRepository): UpdateProductApplicationService
    {
        $categories = [
            'current' => $this->createCategory(self::CURRENT_CATEGORY_ID, 'current', false),
            'active' => $this->createCategory(self::ACTIVE_CATEGORY_ID, 'active', true),
            'inactive' => $this->createCategory(self::INACTIVE_CATEGORY_ID, 'inactive', false),
        ];
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByReferenceForUpdate')->willReturnCallback(
            static fn (CategoryReference $reference): ?Category => $categories[$reference->value()] ?? null
        );

        return new UpdateProductApplicationService($productRepository, $categoryRepository, new ImmediateTransactionManager());
    }

    private function createCategory(string $categoryId, string $reference, bool $active): Category
    {
        return Category::create(new CategoryId($categoryId), new CategoryName($reference), new CategoryReference($reference), new CategoryActive($active));
    }

    private function createProduct(): Product
    {
        return Product::create(
            new ProductId(self::PRODUCT_ID),
            new ProductSku('sku-update'),
            new ProductName('Original'),
            new CategoryId(self::CURRENT_CATEGORY_ID),
            new ProductPrice(100),
        );
    }
}
