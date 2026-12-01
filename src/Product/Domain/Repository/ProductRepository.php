<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Repository;

use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductSku;

interface ProductRepository
{
    /** @return array<string, Product> */
    public function getAll(): array;
    public function save(Product $product): void;
    public function getById(ProductId $productId): ?Product;
    public function getBySku(ProductSku $productSku): ?Product;
    /** @return array<string, Product> */
    public function getByProductCategory(ProductCategory $category): array;
}
