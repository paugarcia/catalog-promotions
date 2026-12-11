<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\DeleteCategory;

use Catalog\Shared\Application\Command;

final readonly class DeleteCategoryCommand implements Command
{
    public function __construct(public string $categoryId)
    {
    }
}

