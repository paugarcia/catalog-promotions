<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Product;

use Catalog\Product\Application\Queries\GetProducts\GetProductsQuery;
use Catalog\Product\Application\Queries\GetProducts\GetProductsQueryHandler;
use Symfony\Component\HttpFoundation\JsonResponse;

final class GetProductsController
{
    public function __invoke(GetProductsQueryHandler $handler): JsonResponse
    {
        return new JsonResponse($handler->handle(new GetProductsQuery()));
    }
}
