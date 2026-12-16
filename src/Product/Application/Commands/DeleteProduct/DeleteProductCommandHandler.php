<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\DeleteProduct;

use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<DeleteProductCommand> */
final readonly class DeleteProductCommandHandler implements CommandHandler
{
    public function __construct(private DeleteProductApplicationService $applicationService)
    {
    }

    public function handle(Command $command): void
    {
        $this->applicationService->delete($command->productId);
    }
}
