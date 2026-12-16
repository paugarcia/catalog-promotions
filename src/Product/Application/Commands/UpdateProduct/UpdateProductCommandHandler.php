<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\UpdateProduct;

use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<UpdateProductCommand> */
final readonly class UpdateProductCommandHandler implements CommandHandler
{
    public function __construct(private UpdateProductApplicationService $applicationService)
    {
    }

    public function handle(Command $command): void
    {
        $this->applicationService->update($command->productId, $command->name, $command->category, $command->price);
    }
}
