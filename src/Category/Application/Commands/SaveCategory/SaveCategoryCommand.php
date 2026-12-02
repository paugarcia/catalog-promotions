<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\SaveCategory;

use Catalog\Shared\Application\Command;

final readonly class SaveCategoryCommand implements Command
{
    public function __construct(
        private string $categoryId,
        private string $name,
        private string $reference,
        private bool $active,
    ) {
    }

    public function categoryId(): string
    {
        return $this->categoryId;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function reference(): string
    {
        return $this->reference;
    }

    public function active(): bool
    {
        return $this->active;
    }
}
