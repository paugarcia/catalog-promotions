<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Http;

use App\Kernel;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
use Symfony\Component\HttpFoundation\Request;

final class CreateCategoryTest extends TestCase
{
    public function testCreatesAndAcceptsIdenticalRetryButRejectsConflicts(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $categoryId = '90000000-0000-4000-8000-' . bin2hex(random_bytes(6));
        $reference = 'create-' . bin2hex(random_bytes(6));
        $body = json_encode(['name' => 'Shoes', 'reference' => $reference, 'active' => false], JSON_THROW_ON_ERROR);
        $path = '/api/categories/' . $categoryId;
        $otherCategoryId = '90000000-0000-4000-8000-' . bin2hex(random_bytes(6));

        try {
            $created = $kernel->handle(Request::create($path, 'PUT', content: $body));
            self::assertSame(201, $created->getStatusCode());
            self::assertSame($path, $created->headers->get('Location'));
            self::assertSame(204, $kernel->handle(Request::create($path, 'PUT', content: $body))->getStatusCode());
            self::assertSame(409, $kernel->handle(Request::create('/api/categories/' . $otherCategoryId, 'PUT', content: $body))->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create('/api/categories/invalid', 'PUT', content: $body))->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create($path, 'PUT', content: '{invalid'))->getStatusCode());
            $different = json_encode(['name' => 'Other', 'reference' => $reference, 'active' => false], JSON_THROW_ON_ERROR);
            self::assertSame(409, $kernel->handle(Request::create($path, 'PUT', content: $different))->getStatusCode());
            self::assertSame(204, $kernel->handle(Request::create($path, 'DELETE'))->getStatusCode());
            self::assertSame(409, $kernel->handle(Request::create($path, 'PUT', content: $body))->getStatusCode());
            self::assertSame(400, $kernel->handle(Request::create($path, 'PUT', content: '{}'))->getStatusCode());
        } finally {
            $connection->delete('categories', ['id' => $categoryId]);
            $connection->delete('categories', ['id' => $otherCategoryId]);
            $kernel->shutdown();
        }
    }
}

