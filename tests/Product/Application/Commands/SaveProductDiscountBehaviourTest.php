<?php

declare(strict_types=1);

namespace App\Tests\Product\Application\Commands;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Application\Commands\SaveProductDiscount\SaveProductDiscountApplicationService;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use PHPUnit\Framework\TestCase;

final class SaveProductDiscountBehaviourTest extends TestCase
{
    public function testResolvesCategoryReferenceWhenSavingDiscount(): void
    {
        $repository = $this->createMock(ProductDiscountRepository::class);
        $repository->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static fn (ProductDiscount $discount): bool => $discount->categoryId()?->value()
                    === '20000000-0000-4000-8000-000000000001'
            ));

        $service = new SaveProductDiscountApplicationService($repository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager());
        $service->save(new DiscountPercentage(20), null, new CategoryReference('boots'));
    }

    public function testRejectsUnknownCategoryReference(): void
    {
        $repository = $this->createMock(ProductDiscountRepository::class);
        $repository->expects(self::never())->method('save');
        $service = new SaveProductDiscountApplicationService($repository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager());

        $this->expectException(CategoryNotFoundException::class);
        $this->expectExceptionMessage(sprintf(CategoryNotFoundException::MESSAGE_TEMPLATE, 'unknown-category'));
        $service->save(new DiscountPercentage(20), null, new CategoryReference('unknown-category'));
    }

    public function testRejectsInactiveCategory(): void
    {
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByReferenceForUpdate')->willReturn(Category::create(
            new CategoryId('20000000-0000-4000-8000-000000000001'),
            new CategoryName('boots'),
            new CategoryReference('boots'),
            new CategoryActive(false),
        ));
        $repository = $this->createMock(ProductDiscountRepository::class);
        $repository->expects(self::never())->method('save');

        $this->expectException(InactiveCategoryException::class);
        (new SaveProductDiscountApplicationService($repository, $categoryRepository, new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager()))
            ->save(new DiscountPercentage(20), null, new CategoryReference('boots'));
    }

    private function createCategoryRepository(): CategoryRepository
    {
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByReferenceForUpdate')->willReturnCallback(
            static fn (CategoryReference $reference): ?Category => $reference->value() === 'boots'
                ? Category::create(
                    new CategoryId('20000000-0000-4000-8000-000000000001'),
                    new CategoryName('boots'),
                    new CategoryReference('boots'),
                    new CategoryActive(true),
                )
                : null
        );

        return $categoryRepository;
    }
}
