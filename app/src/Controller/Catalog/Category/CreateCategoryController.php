<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Category;

use Catalog\Category\Application\Commands\CreateCategory\CreateCategoryCommand;
use Catalog\Category\Application\Commands\CreateCategory\CreateCategoryCommandHandler;
use Catalog\Category\Application\Commands\CreateCategory\CategoryAlreadyCreatedException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Exceptions\InvalidCategoryNameException;
use Catalog\Category\Domain\Exceptions\InvalidCategoryReferenceException;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CreateCategoryController
{
    public function __invoke(string $categoryId, Request $request, CreateCategoryCommandHandler $handler): Response
    {
        try {
            $data = json_decode($request->getContent(), false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return new JsonResponse(['message' => 'Invalid JSON body.'], Response::HTTP_BAD_REQUEST);
        }

        if (!$data instanceof \stdClass) {
            return new JsonResponse(['message' => 'Expected an object with category fields.'], Response::HTTP_BAD_REQUEST);
        }
        $fields = get_object_vars($data);
        if (count($fields) !== 3 || !isset($fields['name'], $fields['reference'], $fields['active'])
            || !is_string($fields['name']) || !is_string($fields['reference']) || !is_bool($fields['active'])) {
            return new JsonResponse(['message' => 'Expected name and reference as strings and active as a boolean.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $handler->handle(new CreateCategoryCommand($categoryId, $fields['name'], $fields['reference'], $fields['active']));
        } catch (CategoryAlreadyCreatedException $exception) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        } catch (CategoryAlreadyExistByIdException | CategoryAlreadyExistByReferenceException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_CONFLICT);
        } catch (InvalidCategoryNameException | InvalidCategoryReferenceException | InvalidUuidException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new Response(null, Response::HTTP_CREATED, ['Location' => '/api/categories/' . $categoryId]);
    }
}

