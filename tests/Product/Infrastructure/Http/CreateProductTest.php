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
use Catalog\Product\Application\Commands\SaveProduct\SaveProductApplicationService;
use Catalog\Product\Application\Commands\SaveProduct\SaveProductCommandHandler;
use Catalog\Product\Infrastructure\Persistence\Memory\ProductInMemoryRepository;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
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

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        self::assertSame('/api/products/' . self::ID, $response->headers->get('Location'));
        self::assertSame(
            Response::HTTP_CONFLICT,
            $this->request(self::ID, self::BODY, $repository)->getStatusCode()
        );
        self::assertSame(
            Response::HTTP_CONFLICT,
            $this->request('10000000-0000-4000-8000-000000000098', self::BODY, $repository)->getStatusCode()
        );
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
            [self::ID, '{"sku":"x","name":"x","category":"unknown-category","price":123}'],
        ] as [$productId, $body]) {
            self::assertSame(Response::HTTP_BAD_REQUEST, $this->request($productId, $body)->getStatusCode());
        }
    }

    public function testPersistsProductsAcrossApiRequests(): void
    {
        $productId = sprintf('30000000-0000-4000-8000-%012d', random_int(1, 999999999999));
        $productSku = 'api-' . bin2hex(random_bytes(6));
        $categoryId = new CategoryId(sprintf('40000000-0000-4000-8000-%012d', random_int(1, 999999999999)));
        $categoryReference = 'api-' . bin2hex(random_bytes(6));
        $body = json_encode([
            'sku' => $productSku,
            'name' => 'Persistent API product',
            'category' => $categoryReference,
            'price' => 12345,
        ], JSON_THROW_ON_ERROR);

        $setupKernel = new Kernel('test', true);
        $setupKernel->boot();

        try {
            $testContainer = $setupKernel->getContainer()->get('test.service_container');
            self::assertInstanceOf(TestContainer::class, $testContainer);
            $categoryRepository = $testContainer->get(CategoryRepository::class);
            self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
            $categoryRepository->save(Category::create(
                $categoryId,
                new CategoryName('Persistent API category'),
                new CategoryReference($categoryReference),
                new CategoryActive(true),
            ));
        } finally {
            $setupKernel->shutdown();
        }

        try {
            self::assertSame(
                Response::HTTP_CREATED,
                $this->request($productId, $body)->getStatusCode()
            );

            $productResponse = $this->getProduct($productId);
            self::assertSame(Response::HTTP_OK, $productResponse->getStatusCode());
            $productResponseContent = $productResponse->getContent();
            self::assertNotFalse($productResponseContent);
            $decodedProduct = json_decode($productResponseContent, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($decodedProduct);
            self::assertSame($productSku, $decodedProduct['sku'] ?? null);
            self::assertSame($categoryReference, $decodedProduct['category'] ?? null);
            self::assertSame(
                Response::HTTP_CONFLICT,
                $this->request($productId, $body)->getStatusCode()
            );
        } finally {
            $kernel = new Kernel('test', true);
            $kernel->boot();

            try {
                $testContainer = $kernel->getContainer()->get('test.service_container');
                self::assertInstanceOf(TestContainer::class, $testContainer);
                $connection = $testContainer->get('doctrine.dbal.default_connection');
                self::assertInstanceOf(Connection::class, $connection);
                $connection->delete('products', ['id' => $productId]);
                $connection->delete('categories', ['id' => $categoryId->value()]);
            } finally {
                $kernel->shutdown();
            }
        }
    }

    private function getProduct(string $productId): Response
    {
        $kernel = new Kernel('test', true);
        try {
            return $kernel->handle(Request::create('/api/products/' . $productId, 'GET'));
        } finally {
            $kernel->shutdown();
        }
    }

    private function request(
        string $productId,
        string $body,
        ?ProductInMemoryRepository $repository = null
    ): Response {
        $kernel = new Kernel('test', true);
        try {
            if ($repository !== null) {
                $kernel->boot();
                $testContainer = $kernel->getContainer()->get('test.service_container');
                self::assertInstanceOf(TestContainer::class, $testContainer);
                $testContainer->set(
                    SaveProductCommandHandler::class,
                    new SaveProductCommandHandler(
                        new SaveProductApplicationService($repository, $this->createCategoryRepository(), new \App\Tests\Shared\TestInfrastructure\ImmediateTransactionManager())
                    )
                );
            }

            return $kernel->handle(Request::create(
                '/api/products/' . $productId,
                'PUT',
                [],
                [],
                [],
                ['CONTENT_TYPE' => 'application/json'],
                $body
            ));
        } finally {
            $kernel->shutdown();
        }
    }

    private function createCategoryRepository(): CategoryRepository
    {
        $categoryRepository = $this->createMock(CategoryRepository::class);
        $categoryRepository->method('getByReferenceForUpdate')->willReturnCallback(
            static fn (CategoryReference $reference): ?Category => $reference->value() === 'boots'
                ? Category::create(
                    new CategoryId('20000000-0000-4000-8000-000000000001'),
                    new CategoryName('boots'),
                    new CategoryReference('boots'),
                    new CategoryActive(true),
                )
                : null
        );

        return $categoryRepository;
    }
}
