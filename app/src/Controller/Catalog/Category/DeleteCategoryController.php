<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Category;

use Catalog\Category\Application\Commands\DeleteCategory\DeleteCategoryCommand;
use Catalog\Category\Application\Commands\DeleteCategory\DeleteCategoryCommandHandler;
use Catalog\Category\Domain\Exceptions\ActiveCategoryCannotBeDeletedException;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundByIdException;
use Catalog\Category\Domain\Exceptions\CategoryWithProductsCannotBeDeletedException;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class DeleteCategoryController
{
    public function __invoke(string $categoryId, DeleteCategoryCommandHandler $handler): Response
    {
        try {
            $handler->handle(new DeleteCategoryCommand($categoryId));
        } catch (InvalidUuidException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (CategoryNotFoundByIdException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (ActiveCategoryCannotBeDeletedException | CategoryWithProductsCannotBeDeletedException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_CONFLICT);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}

