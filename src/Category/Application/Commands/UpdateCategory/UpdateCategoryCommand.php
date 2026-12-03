<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\UpdateCategory;

use Catalog\Shared\Application\Command;

final readonly class UpdateCategoryCommand implements Command
{
    public function __construct(
        public string $categoryId,
        public ?string $name,
        public ?string $reference,
        public ?bool $active,
    ) {
    }
}

