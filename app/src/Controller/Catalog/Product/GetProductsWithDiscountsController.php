<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Product;

use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsQuery;
use Catalog\Product\Application\Queries\GetProductsWithDiscounts\GetProductsWithDiscountsQueryHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class GetProductsWithDiscountsController
{
    public function __invoke(Request $request, GetProductsWithDiscountsQueryHandler $queryHandler): JsonResponse
    {
        $filterCategory = $request->query->get('filterByCategory');
        if ($filterCategory !== null && !is_string($filterCategory)) {
            return new JsonResponse(
                ['message' => 'filterByCategory must be a string.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $query = new GetProductsWithDiscountsQuery($filterCategory);

        try {
            $productsWithDiscounts = $queryHandler->handle($query);
        } catch (\Exception $exception) {
            return new JsonResponse(
                ['message' => '[Error] ' . $exception->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        }

        if (empty($productsWithDiscounts)) {
            return new JsonResponse(
                ['message' => 'Not found products.'],
                Response::HTTP_NOT_FOUND
            );
        }

        return new JsonResponse(
            $productsWithDiscounts,
            Response::HTTP_OK
        );
    }
}
