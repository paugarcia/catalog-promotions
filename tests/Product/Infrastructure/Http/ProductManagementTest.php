<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Http;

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
use Symfony\Component\HttpFoundation\Response;

final class ProductManagementTest extends TestCase
{
    private Kernel $kernel;
    private Connection $connection;
    private CategoryRepository $categoryRepository;
    private ProductRepository $productRepository;
    /** @var list<string> */
    private array $productIds = [];
    /** @var list<string> */
    private array $categoryIds = [];

    protected function setUp(): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();
        $container = $this->kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        $categoryRepository = $container->get(CategoryRepository::class);
        $productRepository = $container->get(ProductRepository::class);
        self::assertInstanceOf(Connection::class, $connection);
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        self::assertInstanceOf(ProductRepository::class, $productRepository);
        $this->connection = $connection;
        $this->categoryRepository = $categoryRepository;
        $this->productRepository = $productRepository;
    }

    protected function tearDown(): void
    {
        foreach ($this->productIds as $productId) {
            $this->connection->delete('products', ['id' => $productId]);
        }
        foreach ($this->categoryIds as $categoryId) {
            $this->connection->delete('categories', ['id' => $categoryId]);
        }
        $this->kernel->shutdown();
    }

    public function testReadsProductWithUtcCreationTime(): void
    {
        $category = $this->createCategory(true);
        $product = $this->createProduct($category);

        $response = $this->kernel->handle(Request::create('/api/products/' . $product->productId()->value()));

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([
            'productId' => $product->productId()->value(),
            'sku' => $product->productSku()->value(),
            'name' => 'Product',
            'category' => $category->categoryReference()->value(),
            'price' => 100,
            'created_at' => $product->createdAt()->value()->format('Y-m-d\TH:i:s.u\Z'),
        ], $this->decode($response));
        self::assertStringEndsWith('Z', $this->decode($response)['created_at']);
    }

    public function testListsNonDeletedProductsAsAnArrayOrderedBySku(): void
    {
        $category = $this->createCategory(true);
        $product = $this->createProduct($category);
        $deletedProduct = $this->createProduct($category);
        self::assertSame(Response::HTTP_NO_CONTENT, $this->delete($deletedProduct)->getStatusCode());

        $response = $this->kernel->handle(Request::create('/api/products'));

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $products = $this->decode($response);
        self::assertTrue(array_is_list($products));
        $skus = array_column($products, 'sku');
        $sortedSkus = $skus;
        sort($sortedSkus, SORT_STRING);
        self::assertSame($sortedSkus, $skus);
        self::assertContains($product->productSku()->value(), $skus);
        self::assertNotContains($deletedProduct->productSku()->value(), $skus);
        foreach ($products as $listedProduct) {
            self::assertSame(['productId', 'sku', 'name', 'category', 'price', 'created_at'], array_keys($listedProduct));
        }
    }

    public function testUpdatesSuppliedFieldsAndValidatesCategories(): void
    {
        $category = $this->createCategory(true);
        $targetCategory = $this->createCategory(true);
        $inactiveCategory = $this->createCategory(false);
        $product = $this->createProduct($category);
        $productId = $product->productId()->value();

        self::assertSame(Response::HTTP_NO_CONTENT, $this->patch($productId, '{"name":"Renamed","price":250}')->getStatusCode());
        $stored = $this->productRepository->getById($product->productId());
        self::assertSame('Renamed', $stored?->productName()->value());
        self::assertSame(250, $stored->productPrice()->value());
        self::assertSame($category->categoryId()->value(), $stored->categoryId()->value());
        self::assertEquals($product->createdAt()->value(), $stored->createdAt()->value());

        self::assertSame(Response::HTTP_NO_CONTENT, $this->patch($productId, json_encode(['category' => $targetCategory->categoryReference()->value()], JSON_THROW_ON_ERROR))->getStatusCode());
        self::assertSame($targetCategory->categoryId()->value(), $this->productRepository->getById($product->productId())?->categoryId()->value());

        self::assertSame(Response::HTTP_CONFLICT, $this->patch($productId, json_encode(['category' => $inactiveCategory->categoryReference()->value()], JSON_THROW_ON_ERROR))->getStatusCode());
        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->patch($productId, '{"category":"unknown-category"}')->getStatusCode());

        self::assertTrue($this->categoryRepository->update($targetCategory->update($targetCategory->categoryName(), $targetCategory->categoryReference(), new CategoryActive(false))));
        self::assertSame(Response::HTTP_NO_CONTENT, $this->patch($productId, json_encode(['category' => $targetCategory->categoryReference()->value(), 'name' => 'Kept'], JSON_THROW_ON_ERROR))->getStatusCode());
        self::assertSame('Kept', $this->productRepository->getById($product->productId())?->productName()->value());

        self::assertSame(Response::HTTP_NOT_FOUND, $this->patch('90000000-0000-4000-8000-' . bin2hex(random_bytes(6)), '{"name":"Missing"}')->getStatusCode());
    }

    public function testRejectsInvalidUpdateInput(): void
    {
        $productId = $this->createProduct($this->createCategory(true))->productId()->value();
        foreach ([
            '{',
            '[]',
            '{}',
            '{"sku":"new-sku"}',
            '{"unknown":"x"}',
            '{"name":null}',
            '{"price":"100"}',
            '{"price":0}',
            '{"name":""}',
            '{"category":1}',
        ] as $body) {
            self::assertSame(Response::HTTP_BAD_REQUEST, $this->patch($productId, $body)->getStatusCode(), $body);
        }
        self::assertSame(Response::HTTP_BAD_REQUEST, $this->patch('invalid', '{"name":"x"}')->getStatusCode());
    }

    public function testDeletesLogicallyAndHidesDeletedProduct(): void
    {
        $category = $this->createCategory(false);
        $product = $this->createProduct($category);
        $productId = $product->productId()->value();

        self::assertSame(Response::HTTP_NO_CONTENT, $this->delete($product)->getStatusCode());
        $deletedAt = $this->connection->fetchOne('SELECT deleted_at FROM products WHERE id = ?', [$productId]);
        self::assertIsString($deletedAt);
        self::assertSame($deletedAt, $this->connection->fetchOne('SELECT updated_at FROM products WHERE id = ?', [$productId]));

        self::assertSame(Response::HTTP_NOT_FOUND, $this->delete($product)->getStatusCode());
        self::assertSame($deletedAt, $this->connection->fetchOne('SELECT deleted_at FROM products WHERE id = ?', [$productId]));
        self::assertSame(Response::HTTP_NOT_FOUND, $this->kernel->handle(Request::create('/api/products/' . $productId))->getStatusCode());
        self::assertSame(Response::HTTP_NOT_FOUND, $this->patch($productId, '{"name":"Restored"}')->getStatusCode());
        self::assertSame(Response::HTTP_BAD_REQUEST, $this->kernel->handle(Request::create('/api/products/invalid', 'DELETE'))->getStatusCode());

        $discounts = $this->kernel->handle(Request::create('/api/products-with-discounts'));
        $discountsContent = $discounts->getContent();
        self::assertNotFalse($discountsContent);
        self::assertStringNotContainsString($productId, $discountsContent);

        self::assertSame(Response::HTTP_NO_CONTENT, $this->kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value(), 'DELETE'))->getStatusCode());
    }

    private function patch(string $productId, string $body): Response
    {
        return $this->kernel->handle(Request::create('/api/products/' . $productId, 'PATCH', content: $body));
    }

    private function delete(Product $product): Response
    {
        return $this->kernel->handle(Request::create('/api/products/' . $product->productId()->value(), 'DELETE'));
    }

    /** @return array<mixed> */
    private function decode(Response $response): array
    {
        $content = $response->getContent();
        self::assertNotFalse($content);
        $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    private function createProduct(Category $category): Product
    {
        $product = Product::create(
            new ProductId('90000000-0000-4000-8000-' . bin2hex(random_bytes(6))),
            new ProductSku('http-' . bin2hex(random_bytes(6))),
            new ProductName('Product'),
            $category->categoryId(),
            new ProductPrice(100),
        );
        $this->productRepository->save($product);
        $this->productIds[] = $product->productId()->value();

        return $product;
    }

    private function createCategory(bool $active): Category
    {
        $category = Category::create(
            new CategoryId('80000000-0000-4000-8000-' . bin2hex(random_bytes(6))),
            new CategoryName('Category'),
            new CategoryReference('http-' . bin2hex(random_bytes(6))),
            new CategoryActive($active),
        );
        $this->categoryRepository->save($category);
        $this->categoryIds[] = $category->categoryId()->value();

        return $category;
    }
}
