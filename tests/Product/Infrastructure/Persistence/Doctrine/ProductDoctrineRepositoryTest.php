<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductCategory;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

final class ProductDoctrineRepositoryTest extends TestCase
{
    public function testPersistsAndReadsProducts(): void
    {
        $productId = new ProductId(sprintf('20000000-0000-4000-8000-%012d', random_int(1, 999999999999)));
        $sku = new ProductSku('persistence-' . bin2hex(random_bytes(6)));
        $product = Product::create(
            $productId,
            $sku,
            new ProductName('Persistent test product'),
            new ProductCategory('persistence-test'),
            new ProductPrice(12345)
        );
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        $repository = $container->get(ProductRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');

        self::assertInstanceOf(ProductRepository::class, $repository);
        self::assertInstanceOf(Connection::class, $connection);

        try {
            $repository->save($product);

            self::assertSame($product->toArray(), $repository->getById($productId)?->toArray());
            self::assertSame($product->toArray(), $repository->getBySku($sku)?->toArray());
            self::assertSame(
                $product->toArray(),
                $repository->getByProductCategory($product->productCategory())[$sku->value()]->toArray()
            );
            self::assertSame($product->toArray(), $repository->getAll()[$sku->value()]->toArray());
        } finally {
            $connection->delete('products', ['id' => $productId->value()]);
            $kernel->shutdown();
        }
    }
}
