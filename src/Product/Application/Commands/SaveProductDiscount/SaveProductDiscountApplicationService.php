<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\SaveProductDiscount;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Application\TransactionManager;

final readonly class SaveProductDiscountApplicationService
{
    public function __construct(
        private ProductDiscountRepository $productDiscountRepository,
        private CategoryRepository $categoryRepository,
        private TransactionManager $transactionManager,
    ) {
    }

    public function save(
        DiscountPercentage $discountPercentage,
        ?ProductSku $productSku,
        ?CategoryReference $categoryReference,
    ): void {
        $this->transactionManager->run(function () use ($discountPercentage, $productSku, $categoryReference): void {
            $category = $categoryReference !== null
                ? $this->categoryRepository->getByReferenceForUpdate($categoryReference)
                : null;

            if ($categoryReference !== null && $category === null) {
                throw new CategoryNotFoundException($categoryReference);
            }

            if ($categoryReference !== null && !$category->isActive()) {
                throw new InactiveCategoryException($categoryReference);
            }

            $productDiscount = ProductDiscount::create(
                $discountPercentage,
                $productSku,
                $category?->categoryId(),
            );

            $this->productDiscountRepository->save($productDiscount);
        });
    }
}
