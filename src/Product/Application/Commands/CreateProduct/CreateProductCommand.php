<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\CreateProduct;

use Catalog\Shared\Application\Command;

final readonly class CreateProductCommand implements Command
{
    public function __construct(
        public string $productId,
        public string $sku,
        public string $name,
        public string $category,
        public int $price,
    ) {
    }
}
