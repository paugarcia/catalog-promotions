<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Http;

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
use Symfony\Component\HttpFoundation\Request;

final class GetCategoriesTest extends TestCase
{
    public function testChangingReferencePreservesProductAndUpdatesProductApi(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $categoryRepository = $container->get(CategoryRepository::class);
        $productRepository = $container->get(ProductRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        self::assertInstanceOf(ProductRepository::class, $productRepository);
        self::assertInstanceOf(Connection::class, $connection);
        $categoryId = new CategoryId('80000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $productId = new ProductId('90000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $originalReference = 'old-' . bin2hex(random_bytes(6));
        $newReference = 'new-' . bin2hex(random_bytes(6));

        try {
            $categoryRepository->save(Category::create($categoryId, new CategoryName('Shoes'), new CategoryReference($originalReference), new CategoryActive(true)));
            $productRepository->save(Product::create($productId, new ProductSku('http-' . bin2hex(random_bytes(6))), new ProductName('Product'), $categoryId, new ProductPrice(100)));
            self::assertSame(409, $kernel->handle(Request::create('/api/categories/' . $categoryId->value(), 'PATCH', content: '{"reference":"boots"}'))->getStatusCode());
            $body = json_encode(['reference' => $newReference], JSON_THROW_ON_ERROR);
            self::assertSame(204, $kernel->handle(Request::create('/api/categories/' . $categoryId->value(), 'PATCH', content: $body))->getStatusCode());

            $detail = $kernel->handle(Request::create('/api/products/' . $productId->value()));
            $content = $detail->getContent();
            self::assertNotFalse($content);
            $product = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($product);
            self::assertSame($newReference, $product['category']);
            self::assertSame($categoryId->value(), $productRepository->getById($productId)?->categoryId()->value());

            $newFilter = $kernel->handle(Request::create('/api/products-with-discounts?filterByCategory=' . $newReference));
            $newContent = $newFilter->getContent();
            self::assertNotFalse($newContent);
            self::assertStringContainsString($productId->value(), $newContent);
            $oldFilter = $kernel->handle(Request::create('/api/products-with-discounts?filterByCategory=' . $originalReference));
            $oldContent = $oldFilter->getContent();
            self::assertNotFalse($oldContent);
            self::assertStringNotContainsString($productId->value(), $oldContent);
        } finally {
            $connection->delete('products', ['id' => $productId->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $kernel->shutdown();
        }
    }

    public function testDeleteRejectsActiveCategoryAndCategoryWithProducts(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $categoryRepository = $container->get(CategoryRepository::class);
        $productRepository = $container->get(ProductRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        self::assertInstanceOf(ProductRepository::class, $productRepository);
        self::assertInstanceOf(Connection::class, $connection);
        $categoryId = new CategoryId('80000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $productId = new ProductId('90000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $category = Category::create($categoryId, new CategoryName('Shoes'), new CategoryReference('http-' . bin2hex(random_bytes(6))), new CategoryActive(true));
        $path = '/api/categories/' . $categoryId->value();

        try {
            $categoryRepository->save($category);
            self::assertSame(409, $kernel->handle(Request::create($path, 'DELETE'))->getStatusCode());
            $productRepository->save(Product::create($productId, new ProductSku('http-' . bin2hex(random_bytes(6))), new ProductName('Product'), $categoryId, new ProductPrice(100)));
            self::assertTrue($categoryRepository->update($category->update($category->categoryName(), $category->categoryReference(), new CategoryActive(false))));
            self::assertSame(409, $kernel->handle(Request::create($path, 'DELETE'))->getStatusCode());
            self::assertNotNull($categoryRepository->getById($categoryId));
        } finally {
            $connection->delete('products', ['id' => $productId->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $kernel->shutdown();
        }
    }

    public function testListsAndReadsOnlyNonDeletedCategories(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $repository = $container->get(CategoryRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(CategoryRepository::class, $repository);
        self::assertInstanceOf(Connection::class, $connection);
        $category = Category::create(
            new CategoryId('80000000-0000-4000-8000-' . bin2hex(random_bytes(6))),
            new CategoryName('Inactive category'),
            new CategoryReference('http-' . bin2hex(random_bytes(6))),
            new CategoryActive(false),
        );

        try {
            $repository->save($category);
            self::assertSame(400, $kernel->handle(Request::create('/api/categories/invalid'))->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create('/api/categories/invalid', 'DELETE'))->getStatusCode());
            $detail = $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value()));
            self::assertSame(200, $detail->getStatusCode());
            $content = $detail->getContent();
            self::assertNotFalse($content);
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($decoded);
            self::assertSame($category->categoryId()->value(), $decoded['id']);
            self::assertFalse($decoded['active']);
            self::assertSame($category->createdAt()->value()->format('Y-m-d\TH:i:s.u\Z'), $decoded['created_at']);

            $productId = '90000000-0000-4000-8000-' . bin2hex(random_bytes(6));
            $productBody = json_encode(['sku' => 'http-' . bin2hex(random_bytes(6)), 'name' => 'Product', 'category' => $category->categoryReference()->value(), 'price' => 100], JSON_THROW_ON_ERROR);
            self::assertSame(409, $kernel->handle(Request::create('/api/products/' . $productId, 'PUT', content: $productBody))->getStatusCode());

            $update = Request::create('/api/categories/' . $category->categoryId()->value(), 'PATCH', content: '{"name":"Updated category"}');
            self::assertSame(204, $kernel->handle($update)->getStatusCode());
            self::assertSame('Updated category', $repository->getById($category->categoryId())?->categoryName()->value());
            $invalidUpdate = Request::create('/api/categories/' . $category->categoryId()->value(), 'PATCH', content: '{"active":null}');
            self::assertSame(400, $kernel->handle($invalidUpdate)->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value(), 'PATCH', content: '{}'))->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value(), 'PATCH', content: '{'))->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create('/api/categories/invalid', 'PATCH', content: '{"name":"New"}'))->getStatusCode());

            $updatedAtBeforeDeletion = $connection->fetchOne('SELECT updated_at FROM categories WHERE id = ?', [$category->categoryId()->value()]);
            self::assertNotFalse($updatedAtBeforeDeletion);
            self::assertSame(204, $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value(), 'DELETE'))->getStatusCode());
            $deletedAt = $connection->fetchOne('SELECT deleted_at FROM categories WHERE id = ?', [$category->categoryId()->value()]);
            self::assertNotFalse($deletedAt);
            self::assertNotNull($deletedAt);
            self::assertSame($deletedAt, $connection->fetchOne('SELECT updated_at FROM categories WHERE id = ?', [$category->categoryId()->value()]));
            self::assertNotSame($updatedAtBeforeDeletion, $deletedAt);
            self::assertSame(404, $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value(), 'DELETE'))->getStatusCode());
            self::assertSame($deletedAt, $connection->fetchOne('SELECT deleted_at FROM categories WHERE id = ?', [$category->categoryId()->value()]));
            self::assertSame(404, $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value()))->getStatusCode());
            $list = $kernel->handle(Request::create('/api/categories'));
            self::assertSame(200, $list->getStatusCode());
            $listContent = $list->getContent();
            self::assertNotFalse($listContent);
            self::assertStringNotContainsString($category->categoryId()->value(), $listContent);
        } finally {
            $connection->delete('categories', ['id' => $category->categoryId()->value()]);
            $kernel->shutdown();
        }
    }
}

