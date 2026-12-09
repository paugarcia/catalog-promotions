<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\CreateCategory;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;

final readonly class CreateCategoryCommandHandler
{
    public function __construct(private CreateCategoryApplicationService $applicationService)
    {
    }

    public function handle(CreateCategoryCommand $command): bool
    {
        return $this->applicationService->create(Category::create(
            new CategoryId($command->categoryId),
            new CategoryName($command->name),
            new CategoryReference($command->reference),
            new CategoryActive($command->active),
        ));
    }
}

