<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Product;

use Catalog\Product\Application\Commands\DeleteProduct\DeleteProductCommand;
use Catalog\Product\Application\Commands\DeleteProduct\DeleteProductCommandHandler;
use Catalog\Product\Domain\Exceptions\ProductNotFoundByIdException;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class DeleteProductController
{
    public function __invoke(string $productId, DeleteProductCommandHandler $handler): Response
    {
        try {
            $handler->handle(new DeleteProductCommand($productId));
        } catch (InvalidUuidException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (ProductNotFoundByIdException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_NOT_FOUND);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
