<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\DeleteCategory;

use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<DeleteCategoryCommand> */
final readonly class DeleteCategoryCommandHandler implements CommandHandler
{
    public function __construct(private DeleteCategoryApplicationService $applicationService)
    {
    }

    public function handle(Command $command): void
    {
        $this->applicationService->delete($command->categoryId);
    }
}

