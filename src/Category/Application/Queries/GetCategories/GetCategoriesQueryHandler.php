<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Queries\GetCategories;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Shared\Application\Query;
use Catalog\Shared\Application\QueryHandler;

final readonly class GetCategoriesQueryHandler implements QueryHandler
{
    public function __construct(private CategoryRepository $categoryRepository)
    {
    }

    /**
     * @param GetCategoriesQuery $query
     * @return list<Category>
     */
    public function handle(Query $query): array
    {
        return $this->categoryRepository->getAll();
    }
}
