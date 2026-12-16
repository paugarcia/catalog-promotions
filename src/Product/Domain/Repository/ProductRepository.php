<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Repository;

use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Category\Domain\ValueObjects\CategoryId;

interface ProductRepository
{
    /** @return array<string, Product> */
    public function getAll(): array;
    public function save(Product $product): void;
    public function updateIfNotDeleted(Product $product): bool;
    public function getById(ProductId $productId): ?Product;
    public function getByIdForUpdate(ProductId $productId): ?Product;
    public function getBySku(ProductSku $productSku): ?Product;
    /** @return array<string, Product> */
    public function getByCategoryId(CategoryId $categoryId): array;
    public function delete(ProductId $productId): void;
}
