<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Queries\GetCategoryById;

use Catalog\Shared\Application\Query;

final readonly class GetCategoryByIdQuery implements Query
{
    public function __construct(private string $categoryId)
    {
    }

    public function categoryId(): string
    {
        return $this->categoryId;
    }
}
