<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Queries\GetCategoryByReference;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Shared\Application\Query;
use Catalog\Shared\Application\QueryHandler;

final readonly class GetCategoryByReferenceQueryHandler implements QueryHandler
{
    public function __construct(private CategoryRepository $categoryRepository)
    {
    }

    public function handle(Query $query): ?Category
    {
        if (!$query instanceof GetCategoryByReferenceQuery) {
            throw new \InvalidArgumentException(
                'GetCategoryByReferenceQueryHandler requires GetCategoryByReferenceQuery.'
            );
        }

        return $this->categoryRepository->getByReference(new CategoryReference($query->reference()));
    }
}
