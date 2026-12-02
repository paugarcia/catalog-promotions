<?php

declare(strict_types=1);

namespace App\Tests\Product\Application\Commands;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Category\Infrastructure\Persistence\Memory\CategoryInMemoryRepository;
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

        $service = new SaveProductDiscountApplicationService(
            $repository,
            new CategoryInMemoryRepository(),
        );
        $service->save(new DiscountPercentage(20), null, new CategoryReference('boots'));
    }

    public function testRejectsUnknownCategoryReference(): void
    {
        $repository = $this->createMock(ProductDiscountRepository::class);
        $repository->expects(self::never())->method('save');
        $service = new SaveProductDiscountApplicationService(
            $repository,
            new CategoryInMemoryRepository(),
        );

        $this->expectException(CategoryNotFoundException::class);
        $this->expectExceptionMessage(sprintf(CategoryNotFoundException::MESSAGE_TEMPLATE, 'unknown-category'));
        $service->save(new DiscountPercentage(20), null, new CategoryReference('unknown-category'));
    }
}
