<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\SaveProductDiscount;

use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Shared\Application\Command;
use Catalog\Shared\Application\CommandHandler;

/** @implements CommandHandler<SaveProductDiscountCommand> */
final readonly class SaveProductDiscountCommandHandler implements CommandHandler
{
    public function __construct(private SaveProductDiscountApplicationService $saveProductDiscountApplicationService)
    {
    }

    /** @param SaveProductDiscountCommand $command */
    public function handle(Command $command): void
    {
        $discountPercentage = new DiscountPercentage($command->percentage());
        $productSku = $command->sku() !== null ? new ProductSku($command->sku()) : null;
        $categoryReference = $command->category() !== null
            ? new CategoryReference($command->category())
            : null;

        $this->saveProductDiscountApplicationService->save(
            $discountPercentage,
            $productSku,
            $categoryReference,
        );
    }
}
