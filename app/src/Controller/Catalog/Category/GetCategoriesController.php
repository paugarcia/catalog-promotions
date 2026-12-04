<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Category;

use Catalog\Category\Application\Queries\GetCategories\GetCategoriesQuery;
use Catalog\Category\Application\Queries\GetCategories\GetCategoriesQueryHandler;
use Catalog\Category\Application\Responses\CategoryResponseMapper;
use Catalog\Category\Domain\Category;
use Symfony\Component\HttpFoundation\JsonResponse;

final class GetCategoriesController
{
    public function __invoke(GetCategoriesQueryHandler $handler, CategoryResponseMapper $mapper): JsonResponse
    {
        $categories = $handler->handle(new GetCategoriesQuery());

        return new JsonResponse(array_map(static fn (Category $category): array => $mapper->map($category), $categories));
    }
}

