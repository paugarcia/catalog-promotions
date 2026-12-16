<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\UpdateProduct;

use Catalog\Shared\Application\Command;

final readonly class UpdateProductCommand implements Command
{
    public function __construct(
        public string $productId,
        public ?string $name,
        public ?string $category,
        public ?int $price,
    ) {
    }
}
