<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProducts;

use Catalog\Shared\Application\QueryHandler;

final readonly class GetProductsQueryHandler implements QueryHandler
{
    public function __construct(private GetProductsApplicationService $applicationService)
    {
    }

    /** @return list<array{productId: string, sku: string, name: string, category: string, price: int, created_at: string}> */
    public function handle(GetProductsQuery $query): array
    {
        return $this->applicationService->getAll();
    }
}
