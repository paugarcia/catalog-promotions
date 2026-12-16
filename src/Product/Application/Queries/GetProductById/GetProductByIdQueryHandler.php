<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Queries\GetProductById;

use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Shared\Application\QueryHandler;

final readonly class GetProductByIdQueryHandler implements QueryHandler
{
    public function __construct(private GetProductByIdApplicationService $applicationService)
    {
    }

    /**
     * @return array{productId: string, sku: string, name: string, category: string, price: int, created_at: string}|null
     */
    public function handle(GetProductByIdQuery $query): ?array
    {
        return $this->applicationService->getById(new ProductId($query->productId()));
    }
}
