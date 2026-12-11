<?php

declare(strict_types=1);

namespace App\Tests\Category\Application;

use Catalog\Category\Application\Commands\DeleteCategory\DeleteCategoryApplicationService;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\ActiveCategoryCannotBeDeletedException;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundByIdException;
use Catalog\Category\Domain\Exceptions\CategoryWithProductsCannotBeDeletedException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Application\TransactionManager;
use PHPUnit\Framework\TestCase;

final class DeleteCategoryTest extends TestCase
{
    public function testDeletesInactiveCategoryWithoutProducts(): void
    {
        $category = $this->category(false);
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByIdForUpdate')->willReturn($category);
        $categoryRepository->expects(self::once())->method('delete')->with(self::callback(
            static fn (Category $deletedCategory): bool => $deletedCategory->isDeleted()
                && $deletedCategory->categoryId()->value() === $category->categoryId()->value(),
        ));
        $productRepository = $this->createMock(ProductRepository::class);
        $productRepository->method('getByCategoryId')->willReturn([]);

        (new DeleteCategoryApplicationService($categoryRepository, $productRepository, $this->transactionManager()))
            ->delete($category->categoryId()->value());
    }

    /**
     * @dataProvider rejectedCategories
     * @param class-string<\DomainException> $expectedException
     */
    public function testRejectsDeletion(?Category $category, bool $hasProducts, string $expectedException): void
    {
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByIdForUpdate')->willReturn($category);
        $categoryRepository->expects(self::never())->method('delete');
        $productRepository = $this->createMock(ProductRepository::class);
        $products = $hasProducts ? ['sku' => Product::create(
            new ProductId('20000000-0000-4000-8000-000000000001'),
            new ProductSku('sku'),
            new ProductName('Product'),
            new CategoryId('10000000-0000-4000-8000-000000000001'),
            new ProductPrice(100),
        )] : [];
        $productRepository->method('getByCategoryId')->willReturn($products);

        $this->expectException($expectedException);
        (new DeleteCategoryApplicationService($categoryRepository, $productRepository, $this->transactionManager()))
            ->delete('10000000-0000-4000-8000-000000000001');
    }

    /** @return iterable<string, array{?Category, bool, class-string<\DomainException>}> */
    public static function rejectedCategories(): iterable
    {
        yield 'missing' => [null, false, CategoryNotFoundByIdException::class];
        yield 'active' => [self::category(true), false, ActiveCategoryCannotBeDeletedException::class];
        yield 'with products' => [self::category(false), true, CategoryWithProductsCannotBeDeletedException::class];
    }

    private static function category(bool $active): Category
    {
        return Category::create(new CategoryId('10000000-0000-4000-8000-000000000001'), new CategoryName('Shoes'), new CategoryReference('shoes'), new CategoryActive($active));
    }

    private function transactionManager(): TransactionManager
    {
        return new class implements TransactionManager {
            public function run(callable $operation): void
            {
                $operation();
            }
        };
    }
}

