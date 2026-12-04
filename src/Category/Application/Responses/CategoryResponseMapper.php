<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Responses;

use Catalog\Category\Domain\Category;

final readonly class CategoryResponseMapper
{
    /** @return array{id: string, name: string, reference: string, active: bool, created_at: string} */
    public function map(Category $category): array
    {
        return [
            ...$category->toArray(),
            'created_at' => $category->createdAt()->value()->format('Y-m-d\TH:i:s.u\Z'),
        ];
    }
}

