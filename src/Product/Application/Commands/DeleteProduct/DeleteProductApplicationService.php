<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\DeleteProduct;

use Catalog\Product\Domain\Exceptions\ProductNotFoundByIdException;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Shared\Application\TransactionManager;

final readonly class DeleteProductApplicationService
{
    public function __construct(
        private ProductRepository $productRepository,
        private TransactionManager $transactionManager,
    ) {
    }

    public function delete(string $productId): void
    {
        $productId = new ProductId($productId);
        $this->transactionManager->run(function () use ($productId): void {
            if ($this->productRepository->getByIdForUpdate($productId) === null) {
                throw new ProductNotFoundByIdException($productId);
            }

            $this->productRepository->delete($productId);
        });
    }
}
