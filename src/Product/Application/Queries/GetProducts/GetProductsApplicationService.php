<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProducts;

use Catalog\Product\Application\Responses\ProductResponseMapper;
use Catalog\Product\Domain\Repository\ProductRepository;

final readonly class GetProductsApplicationService
{
    public function __construct(
        private ProductRepository $repository,
        private ProductResponseMapper $productResponseMapper,
    ) {
    }

    /** @return list<array{productId: string, sku: string, name: string, category: string, price: int, created_at: string}> */
    public function getAll(): array
    {
        return $this->productResponseMapper->mapProducts($this->repository->getAll());
    }
}
