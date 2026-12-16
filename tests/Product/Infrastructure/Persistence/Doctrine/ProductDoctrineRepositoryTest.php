<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductCreatedAt;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class ProductDoctrineRepositoryTest extends TestCase
{
    public function testPersistsAndReadsProducts(): void
    {
        $productId = new ProductId(sprintf('20000000-0000-4000-8000-%012d', random_int(1, 999999999999)));
        $categoryId = new CategoryId(sprintf('30000000-0000-4000-8000-%012d', random_int(1, 999999999999)));
        $categoryReference = new CategoryReference('persistence-' . bin2hex(random_bytes(6)));
        $productSku = new ProductSku('persistence-' . bin2hex(random_bytes(6)));
        $category = Category::create(
            $categoryId,
            new CategoryName('Persistence test category'),
            $categoryReference,
            new CategoryActive(false),
        );
        $product = Product::create(
            $productId,
            $productSku,
            new ProductName('Persistent test product'),
            $categoryId,
            new ProductPrice(12345)
        );
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $repository = $container->get(ProductRepository::class);
        $categoryRepository = $container->get(CategoryRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');

        self::assertInstanceOf(ProductRepository::class, $repository);
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        self::assertInstanceOf(Connection::class, $connection);

        try {
            $categoryRepository->save($category);
            $repository->save($product);

            self::assertSame($product->toArray(), $repository->getById($productId)?->toArray());
            self::assertSame($product->toArray(), $repository->getBySku($productSku)?->toArray());
            self::assertSame(
                $product->toArray(),
                $repository->getByCategoryId($categoryId)[$productSku->value()]->toArray()
            );
            self::assertSame($product->toArray(), $repository->getAll()[$productSku->value()]->toArray());
        } finally {
            $connection->delete('products', ['id' => $productId->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $kernel->shutdown();
        }
    }

    public function testTracksLifecycleTimestampsAndScopesSkuToNonDeletedProducts(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $repository = $container->get(ProductRepository::class);
        $categoryRepository = $container->get(CategoryRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(ProductRepository::class, $repository);
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        self::assertInstanceOf(Connection::class, $connection);
        $categoryId = new CategoryId('30000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $productSku = new ProductSku('lifecycle-' . bin2hex(random_bytes(6)));
        $createdAt = new ProductCreatedAt(new \DateTimeImmutable('2026-01-02 03:04:05.123456', new \DateTimeZone('Europe/Madrid')));
        $product = Product::create(
            new ProductId('20000000-0000-4000-8000-' . bin2hex(random_bytes(6))),
            $productSku,
            new ProductName('Lifecycle product'),
            $categoryId,
            new ProductPrice(100),
            $createdAt,
        );
        $reusingProduct = Product::create(
            new ProductId('20000000-0000-4000-8000-' . bin2hex(random_bytes(6))),
            $productSku,
            new ProductName('Reusing product'),
            $categoryId,
            new ProductPrice(200),
        );
        $updatedAt = fn (): mixed => $connection->fetchOne('SELECT updated_at FROM products WHERE id = ?', [$product->productId()->value()]);

        try {
            $categoryRepository->save(Category::create($categoryId, new CategoryName('Lifecycle'), new CategoryReference('lifecycle-' . bin2hex(random_bytes(6))), new CategoryActive(false)));
            $repository->save($product);
            self::assertSame('2026-01-02 02:04:05.123456', $connection->fetchOne('SELECT created_at FROM products WHERE id = ?', [$product->productId()->value()]));
            self::assertSame('2026-01-02 02:04:05.123456', $updatedAt());

            try {
                $repository->save($reusingProduct);
                self::fail('Two non-deleted products cannot share a SKU.');
            } catch (ProductAlreadyExistBySkuException) {
            }

            self::assertTrue($repository->updateIfNotDeleted($product));
            self::assertSame('2026-01-02 02:04:05.123456', $updatedAt());

            $renamedProduct = $product->update(new ProductName('Renamed'), $categoryId, new ProductPrice(300));
            self::assertTrue($repository->updateIfNotDeleted($renamedProduct));
            $updatedAtAfterChange = $updatedAt();
            self::assertNotSame('2026-01-02 02:04:05.123456', $updatedAtAfterChange);
            $storedProduct = $repository->getByIdForUpdate($product->productId());
            self::assertSame($renamedProduct->toArray(), $storedProduct?->toArray());
            self::assertEquals($createdAt->value(), $storedProduct->createdAt()->value());

            $repository->delete($product->productId());
            $deletedAt = $connection->fetchOne('SELECT deleted_at FROM products WHERE id = ?', [$product->productId()->value()]);
            self::assertIsString($deletedAt);
            self::assertSame($deletedAt, $updatedAt());
            $repository->delete($product->productId());
            self::assertSame($deletedAt, $connection->fetchOne('SELECT deleted_at FROM products WHERE id = ?', [$product->productId()->value()]));

            self::assertFalse($repository->updateIfNotDeleted($renamedProduct));
            self::assertNull($repository->getById($product->productId()));
            self::assertNull($repository->getByIdForUpdate($product->productId()));
            self::assertNull($repository->getBySku($productSku));
            self::assertSame([], $repository->getByCategoryId($categoryId));
            self::assertArrayNotHasKey($productSku->value(), $repository->getAll());

            try {
                $repository->save($product);
                self::fail('A deleted product UUID remains reserved.');
            } catch (ProductAlreadyExistByIdException) {
            }

            $repository->save($reusingProduct);
            self::assertSame($reusingProduct->toArray(), $repository->getBySku($productSku)?->toArray());
        } finally {
            $connection->delete('products', ['id' => $reusingProduct->productId()->value()]);
            $connection->delete('products', ['id' => $product->productId()->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $kernel->shutdown();
        }
    }
}
