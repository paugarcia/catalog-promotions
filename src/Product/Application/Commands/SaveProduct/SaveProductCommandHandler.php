<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\SaveProduct;

use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<SaveProductCommand> */
final readonly class SaveProductCommandHandler implements CommandHandler
{
    public function __construct(private SaveProductApplicationService $saveProductApplicationService)
    {
    }

    /** @param SaveProductCommand $command */
    public function handle(Command $command): void
    {
        $productId = new ProductId($command->productId());
        $productSku = new ProductSku($command->sku());
        $productName = new ProductName($command->name());
        $categoryReference = new CategoryReference($command->category());
        $productPrice = new ProductPrice($command->price());

        $this->saveProductApplicationService->save(
            $productId,
            $productSku,
            $productName,
            $categoryReference,
            $productPrice
        );
    }
}
