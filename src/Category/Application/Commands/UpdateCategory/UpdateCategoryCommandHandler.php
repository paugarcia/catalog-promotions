<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\UpdateCategory;

use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<UpdateCategoryCommand> */
final readonly class UpdateCategoryCommandHandler implements CommandHandler
{
    public function __construct(private UpdateCategoryApplicationService $applicationService)
    {
    }

    public function handle(Command $command): void
    {
        $this->applicationService->update($command->categoryId, $command->name, $command->reference, $command->active);
    }
}

