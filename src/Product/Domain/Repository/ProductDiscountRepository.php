<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Repository;

use Catalog\Product\Domain\ProductDiscount;

interface ProductDiscountRepository
{
    /** @return list<ProductDiscount> */
    public function getAll(): array;
    public function save(ProductDiscount $productDiscount): void;
}
