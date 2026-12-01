<?php

namespace App\Tests\Product\Infrastructure\Http;

use App\Kernel;
use Catalog\Product\Application\Commands\SaveProduct\SaveProductApplicationService;
use Catalog\Product\Application\Commands\SaveProduct\SaveProductCommandHandler;
use Catalog\Product\Infrastructure\Persistence\Memory\ProductInMemoryRepository;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CreateProductTest extends TestCase
{
    private const ID = '10000000-0000-4000-8000-000000000099';
    private const BODY = '{"sku":"new-sku","name":"New product","category":"boots","price":12345}';

    public function testCreatesProductAndRejectsDuplicates(): void
    {
        $repository = new ProductInMemoryRepository();
        $response = $this->request(self::ID, self::BODY, $repository);
        self::assertSame(201, $response->getStatusCode());
        self::assertSame('/api/products/' . self::ID, $response->headers->get('Location'));
        self::assertSame(409, $this->request(self::ID, self::BODY, $repository)->getStatusCode());
        self::assertSame(409, $this->request('10000000-0000-4000-8000-000000000098', self::BODY, $repository)->getStatusCode());
    }

    public function testRejectsInvalidInput(): void
    {
        foreach ([
            ['invalid', self::BODY],
            [self::ID, '{'],
            [self::ID, '{}'],
            [self::ID, '{"sku":"x","name":"x","category":"x","price":"123"}'],
            [self::ID, '{"sku":"x","name":"","category":"x","price":123}'],
            [self::ID, '{"sku":"x","name":"x","category":"x","price":0}'],
        ] as [$id, $body]) {
            self::assertSame(400, $this->request($id, $body)->getStatusCode());
        }
    }

    public function testPersistsProductsAcrossApiRequests(): void
    {
        $id = sprintf('30000000-0000-4000-8000-%012d', random_int(1, 999999999999));
        $sku = 'api-' . bin2hex(random_bytes(6));
        $body = json_encode([
            'sku' => $sku,
            'name' => 'Persistent API product',
            'category' => 'api-test',
            'price' => 12345,
        ], JSON_THROW_ON_ERROR);

        try {
            self::assertSame(Response::HTTP_CREATED, $this->request($id, $body)->getStatusCode());

            $productResponse = $this->getProduct($id);
            self::assertSame(Response::HTTP_OK, $productResponse->getStatusCode());
            self::assertSame($sku, json_decode($productResponse->getContent(), true)['sku']);
            self::assertSame(Response::HTTP_CONFLICT, $this->request($id, $body)->getStatusCode());
        } finally {
            $kernel = new Kernel('test', true);
            $kernel->boot();

            try {
                $connection = $kernel->getContainer()->get('test.service_container')->get('doctrine.dbal.default_connection');
                self::assertInstanceOf(Connection::class, $connection);
                $connection->delete('products', ['id' => $id]);
            } finally {
                $kernel->shutdown();
            }
        }
    }

    private function getProduct(string $id): Response
    {
        $kernel = new Kernel('test', true);
        try {
            return $kernel->handle(Request::create('/api/products/' . $id, 'GET'));
        } finally {
            $kernel->shutdown();
        }
    }

    private function request(string $id, string $body, ?ProductInMemoryRepository $repository = null): Response
    {
        $kernel = new Kernel('test', true);
        try {
            if ($repository !== null) {
                $kernel->boot();
                $kernel->getContainer()->get('test.service_container')->set(SaveProductCommandHandler::class, new SaveProductCommandHandler(new SaveProductApplicationService($repository)));
            }
            return $kernel->handle(Request::create('/api/products/' . $id, 'PUT', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body));
        } finally {
            $kernel->shutdown();
        }
    }
}
