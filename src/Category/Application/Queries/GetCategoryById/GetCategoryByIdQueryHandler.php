<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Queries\GetCategoryById;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Shared\Application\Query;
use Catalog\Shared\Application\QueryHandler;

final readonly class GetCategoryByIdQueryHandler implements QueryHandler
{
    public function __construct(private CategoryRepository $categoryRepository)
    {
    }

    public function handle(Query $query): ?Category
    {
        if (!$query instanceof GetCategoryByIdQuery) {
            throw new \InvalidArgumentException('GetCategoryByIdQueryHandler requires GetCategoryByIdQuery.');
        }

        return $this->categoryRepository->getById(new CategoryId($query->categoryId()));
    }
}
