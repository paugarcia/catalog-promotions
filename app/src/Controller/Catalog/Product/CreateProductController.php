<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Product;

use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\Exceptions\InvalidCategoryReferenceException;
use Catalog\Product\Application\Commands\CreateProduct\CreateProductCommand;
use Catalog\Product\Application\Commands\CreateProduct\CreateProductCommandHandler;
use Catalog\Product\Application\Commands\CreateProduct\ProductAlreadyCreatedException;
use Catalog\Product\Domain\Exceptions\InvalidProductNameException;
use Catalog\Product\Domain\Exceptions\InvalidProductPriceException;
use Catalog\Product\Domain\Exceptions\InvalidProductSkuException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CreateProductController
{
    public function __invoke(string $productId, Request $request, CreateProductCommandHandler $handler): Response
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
        if (count($fields) !== 4 || !isset($fields['sku'], $fields['name'], $fields['category'], $fields['price'])
            || !is_string($fields['sku']) || !is_string($fields['name']) || !is_string($fields['category'])
            || !is_int($fields['price'])) {
            return new JsonResponse(['message' => 'Expected sku, name and category as strings and price as an integer.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $handler->handle(new CreateProductCommand($productId, $fields['sku'], $fields['name'], $fields['category'], $fields['price']));
        } catch (ProductAlreadyCreatedException $exception) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        } catch (ProductAlreadyExistByIdException | ProductAlreadyExistBySkuException | InactiveCategoryException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_CONFLICT);
        } catch (CategoryNotFoundException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        } catch (InvalidProductSkuException | InvalidProductNameException | InvalidProductPriceException | InvalidCategoryReferenceException | InvalidUuidException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new Response(null, Response::HTTP_CREATED, ['Location' => '/api/products/' . $productId]);
    }
}
