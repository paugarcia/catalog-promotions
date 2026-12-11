<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Category;

use Catalog\Category\Application\Queries\GetCategoryById\GetCategoryByIdQuery;
use Catalog\Category\Application\Queries\GetCategoryById\GetCategoryByIdQueryHandler;
use Catalog\Category\Application\Responses\CategoryResponseMapper;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class GetCategoryByIdController
{
    public function __invoke(string $categoryId, GetCategoryByIdQueryHandler $handler, CategoryResponseMapper $mapper): JsonResponse
    {
        try {
            $category = $handler->handle(new GetCategoryByIdQuery($categoryId));
        } catch (InvalidUuidException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        if ($category === null) {
            return new JsonResponse(['message' => 'Category not found.'], Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse($mapper->map($category));
    }
}

