<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\DeleteProduct;

use Catalog\Shared\Application\Command;

final readonly class DeleteProductCommand implements Command
{
    public function __construct(public string $productId)
    {
    }
}
