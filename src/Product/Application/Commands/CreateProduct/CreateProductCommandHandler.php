<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\CreateProduct;

use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<CreateProductCommand> */
final readonly class CreateProductCommandHandler implements CommandHandler
{
    public function __construct(private CreateProductApplicationService $applicationService)
    {
    }

    public function handle(Command $command): void
    {
        $this->applicationService->create(
            new ProductId($command->productId),
            new ProductSku($command->sku),
            new ProductName($command->name),
            new CategoryReference($command->category),
            new ProductPrice($command->price),
        );
    }
}
