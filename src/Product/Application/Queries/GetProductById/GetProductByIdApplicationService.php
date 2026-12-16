<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProductById;

use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Application\Responses\ProductResponseMapper;

final readonly class GetProductByIdApplicationService
{
    public function __construct(
        private ProductRepository $repository,
        private ProductResponseMapper $productResponseMapper,
    ) {
    }

    /** @return array{productId: string, sku: string, name: string, category: string, price: int, created_at: string}|null */
    public function getById(ProductId $productId): ?array
    {
        $product = $this->repository->getById($productId);

        return $product === null ? null : $this->productResponseMapper->mapProduct($product);
    }
}
