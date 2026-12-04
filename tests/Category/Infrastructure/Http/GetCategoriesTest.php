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
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
use Symfony\Component\HttpFoundation\Request;

final class GetCategoriesTest extends TestCase
{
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
            $detail = $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value()));
            self::assertSame(200, $detail->getStatusCode());
            $content = $detail->getContent();
            self::assertNotFalse($content);
            $decoded = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($decoded);
            self::assertSame($category->categoryId()->value(), $decoded['id']);
            self::assertFalse($decoded['active']);
            self::assertSame($category->createdAt()->value()->format('Y-m-d\TH:i:s.u\Z'), $decoded['created_at']);

            $update = Request::create('/api/categories/' . $category->categoryId()->value(), 'PATCH', content: '{"name":"Updated category"}');
            self::assertSame(204, $kernel->handle($update)->getStatusCode());
            self::assertSame('Updated category', $repository->getById($category->categoryId())?->categoryName()->value());
            $invalidUpdate = Request::create('/api/categories/' . $category->categoryId()->value(), 'PATCH', content: '{"active":null}');
            self::assertSame(400, $kernel->handle($invalidUpdate)->getStatusCode());

            self::assertSame(204, $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value(), 'DELETE'))->getStatusCode());
            self::assertSame(404, $kernel->handle(Request::create('/api/categories/' . $category->categoryId()->value(), 'DELETE'))->getStatusCode());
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

