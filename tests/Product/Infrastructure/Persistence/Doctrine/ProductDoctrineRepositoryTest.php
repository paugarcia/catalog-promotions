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
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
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
}
