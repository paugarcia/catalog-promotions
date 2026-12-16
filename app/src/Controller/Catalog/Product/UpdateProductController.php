<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Product;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Exceptions\InvalidCategoryReferenceException;
use Catalog\Product\Application\Commands\UpdateProduct\UpdateProductCommand;
use Catalog\Product\Application\Commands\UpdateProduct\UpdateProductCommandHandler;
use Catalog\Product\Domain\Exceptions\InvalidProductNameException;
use Catalog\Product\Domain\Exceptions\InvalidProductPriceException;
use Catalog\Product\Domain\Exceptions\ProductNotFoundByIdException;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class UpdateProductController
{
    public function __invoke(string $productId, Request $request, UpdateProductCommandHandler $handler): Response
    {
        try {
            $data = json_decode($request->getContent(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return new JsonResponse(['message' => 'Invalid JSON body.'], Response::HTTP_BAD_REQUEST);
        }

        if (!$data instanceof \stdClass) {
            return new JsonResponse(['message' => 'Expected an object with product fields.'], Response::HTTP_BAD_REQUEST);
        }
        $fields = get_object_vars($data);
        if ($fields === [] || array_diff(array_keys($fields), ['name', 'category', 'price']) !== []
            || (array_key_exists('name', $fields) && !is_string($fields['name']))
            || (array_key_exists('category', $fields) && !is_string($fields['category']))
            || (array_key_exists('price', $fields) && !is_int($fields['price']))) {
            return new JsonResponse(['message' => 'Invalid product fields.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $handler->handle(new UpdateProductCommand($productId, $fields['name'] ?? null, $fields['category'] ?? null, $fields['price'] ?? null));
        } catch (ProductNotFoundByIdException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (InactiveCategoryException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_CONFLICT);
        } catch (CategoryNotFoundException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (InvalidProductNameException | InvalidProductPriceException | InvalidCategoryReferenceException | InvalidUuidException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
