<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Queries\GetCategoryByReference;

use Catalog\Shared\Application\Query;

final readonly class GetCategoryByReferenceQuery implements Query
{
    public function __construct(private string $reference)
    {
    }

    public function reference(): string
    {
        return $this->reference;
    }
}
