<?php

declare(strict_types=1);

namespace App\Controller\Catalog\Category;

use Catalog\Category\Application\Commands\UpdateCategory\UpdateCategoryCommand;
use Catalog\Category\Application\Commands\UpdateCategory\UpdateCategoryCommandHandler;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundByIdException;
use Catalog\Category\Domain\Exceptions\InvalidCategoryNameException;
use Catalog\Category\Domain\Exceptions\InvalidCategoryReferenceException;
use Catalog\Shared\Domain\Exceptions\InvalidUuidException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class UpdateCategoryController
{
    public function __invoke(string $categoryId, Request $request, UpdateCategoryCommandHandler $handler): Response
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
        if ($fields === [] || array_diff(array_keys($fields), ['name', 'reference', 'active']) !== []
            || (array_key_exists('name', $fields) && !is_string($fields['name']))
            || (array_key_exists('reference', $fields) && !is_string($fields['reference']))
            || (array_key_exists('active', $fields) && !is_bool($fields['active']))) {
            return new JsonResponse(['message' => 'Invalid category fields.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $handler->handle(new UpdateCategoryCommand($categoryId, $fields['name'] ?? null, $fields['reference'] ?? null, $fields['active'] ?? null));
        } catch (CategoryNotFoundByIdException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_NOT_FOUND);
        } catch (CategoryAlreadyExistByReferenceException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_CONFLICT);
        } catch (InvalidCategoryNameException | InvalidCategoryReferenceException | InvalidUuidException $exception) {
            return new JsonResponse(['message' => '[Error] ' . $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}

