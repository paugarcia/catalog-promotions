<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\SaveProductDiscount;

use Catalog\Shared\Application\Command;

final readonly class SaveProductDiscountCommand implements Command
{
    public function __construct(
        private int $percentage,
        private ?string $productSku,
        private ?string $category,
    )
    {
    }

    public function percentage(): int
    {
        return $this->percentage;
    }

    public function sku(): ?string
    {
        return $this->productSku;
    }

    public function category(): ?string
    {
        return $this->category;
    }
}
