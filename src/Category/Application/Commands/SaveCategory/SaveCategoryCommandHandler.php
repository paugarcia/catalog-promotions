<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\SaveCategory;

use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<SaveCategoryCommand> */
final readonly class SaveCategoryCommandHandler implements CommandHandler
{
    public function __construct(private SaveCategoryApplicationService $applicationService)
    {
    }

    public function handle(Command $command): void
    {
        $category = Category::create(
            new CategoryId($command->categoryId()),
            new CategoryName($command->name()),
            new CategoryReference($command->reference()),
            new CategoryActive($command->active()),
        );

        $this->applicationService->save($category);
    }
}
