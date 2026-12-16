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
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CreateProductTest extends TestCase
{
    private Kernel $kernel;
    private Connection $connection;
    private CategoryRepository $categoryRepository;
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
        self::assertInstanceOf(Connection::class, $connection);
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        $this->connection = $connection;
        $this->categoryRepository = $categoryRepository;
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

    public function testCreatesProductAndHandlesRetriesAndConflicts(): void
    {
        $category = $this->createCategory(true);
        $productId = $this->newProductId();
        $sku = 'http-' . bin2hex(random_bytes(6));
        $body = $this->body($sku, 'Product', $category->categoryReference()->value(), 12345);

        $created = $this->put($productId, $body);
        self::assertSame(Response::HTTP_CREATED, $created->getStatusCode());
        self::assertSame('/api/products/' . $productId, $created->headers->get('Location'));
        self::assertSame('', $created->getContent());

        self::assertSame(Response::HTTP_NO_CONTENT, $this->put($productId, $body)->getStatusCode());
        self::assertSame(Response::HTTP_CONFLICT, $this->put($productId, $this->body($sku, 'Other', $category->categoryReference()->value(), 12345))->getStatusCode());
        self::assertSame(Response::HTTP_CONFLICT, $this->put($this->newProductId(), $body)->getStatusCode());

        self::assertTrue($this->categoryRepository->update($category->update($category->categoryName(), $category->categoryReference(), new CategoryActive(false))));
        self::assertSame(Response::HTTP_NO_CONTENT, $this->put($productId, $body)->getStatusCode());

        $renamedReference = 'renamed-' . bin2hex(random_bytes(6));
        self::assertTrue($this->categoryRepository->update($category->update($category->categoryName(), new CategoryReference($renamedReference), new CategoryActive(false))));
        self::assertSame(Response::HTTP_CONFLICT, $this->put($productId, $body)->getStatusCode());
    }

    public function testDeletedUuidIsReservedAndDeletedSkuCanBeReused(): void
    {
        $category = $this->createCategory(true);
        $productId = $this->newProductId();
        $sku = 'http-' . bin2hex(random_bytes(6));
        $body = $this->body($sku, 'Product', $category->categoryReference()->value(), 100);

        self::assertSame(Response::HTTP_CREATED, $this->put($productId, $body)->getStatusCode());
        self::assertSame(Response::HTTP_NO_CONTENT, $this->kernel->handle(Request::create('/api/products/' . $productId, 'DELETE'))->getStatusCode());
        self::assertSame(Response::HTTP_CONFLICT, $this->put($productId, $body)->getStatusCode());

        $newProductId = $this->newProductId();
        self::assertSame(Response::HTTP_CREATED, $this->put($newProductId, $body)->getStatusCode());
        self::assertSame(Response::HTTP_OK, $this->kernel->handle(Request::create('/api/products/' . $newProductId))->getStatusCode());
    }

    public function testRejectsInactiveMissingAndDeletedCategories(): void
    {
        $inactiveCategory = $this->createCategory(false);
        $deletedCategory = $this->createCategory(false);
        self::assertSame(Response::HTTP_NO_CONTENT, $this->kernel->handle(Request::create('/api/categories/' . $deletedCategory->categoryId()->value(), 'DELETE'))->getStatusCode());

        self::assertSame(Response::HTTP_CONFLICT, $this->put($this->newProductId(), $this->body('http-' . bin2hex(random_bytes(6)), 'Product', $inactiveCategory->categoryReference()->value(), 100))->getStatusCode());
        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->put($this->newProductId(), $this->body('http-' . bin2hex(random_bytes(6)), 'Product', 'unknown-category', 100))->getStatusCode());
        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $this->put($this->newProductId(), $this->body('http-' . bin2hex(random_bytes(6)), 'Product', $deletedCategory->categoryReference()->value(), 100))->getStatusCode());
    }

    public function testRejectsInvalidInput(): void
    {
        $productId = $this->newProductId();
        foreach ([
            ['invalid', '{"sku":"x","name":"x","category":"boots","price":123}'],
            [$productId, '{'],
            [$productId, '[]'],
            [$productId, '"text"'],
            [$productId, '{}'],
            [$productId, '{"sku":"x","name":"x","category":"boots"}'],
            [$productId, '{"sku":"x","name":"x","category":"boots","price":"123"}'],
            [$productId, '{"sku":"x","name":"x","category":"boots","price":12.5}'],
            [$productId, '{"sku":"x","name":null,"category":"boots","price":123}'],
            [$productId, '{"sku":"x","name":"x","category":"boots","price":123,"extra":true}'],
            [$productId, '{"sku":"x","name":"","category":"boots","price":123}'],
            [$productId, '{"sku":"","name":"x","category":"boots","price":123}'],
            [$productId, '{"sku":"x","name":"x","category":"boots","price":0}'],
        ] as [$id, $body]) {
            self::assertSame(Response::HTTP_BAD_REQUEST, $this->put($id, $body)->getStatusCode(), $body);
        }
    }

    private function put(string $productId, string $body): Response
    {
        return $this->kernel->handle(Request::create('/api/products/' . $productId, 'PUT', content: $body));
    }

    private function body(string $sku, string $name, string $category, int $price): string
    {
        return json_encode(['sku' => $sku, 'name' => $name, 'category' => $category, 'price' => $price], JSON_THROW_ON_ERROR);
    }

    private function newProductId(): string
    {
        $productId = '90000000-0000-4000-8000-' . bin2hex(random_bytes(6));
        $this->productIds[] = $productId;

        return $productId;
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
