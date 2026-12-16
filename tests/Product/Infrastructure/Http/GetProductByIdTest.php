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
use Catalog\Product\Application\Queries\GetProductById\GetProductByIdApplicationService;
use Catalog\Product\Application\Queries\GetProductById\GetProductByIdQueryHandler;
use Catalog\Product\Application\Responses\ProductResponseMapper;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\Repository\ProductRepository;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class GetProductByIdTest extends TestCase
{
    public function testReturnsProductForExistingId(): void
    {
        $product = Product::create(
            new ProductId('10000000-0000-4000-8000-000000000099'),
            new ProductSku('test-sku'),
            new ProductName('Test product'),
            new CategoryId('20000000-0000-4000-8000-000000000001'),
            new ProductPrice(12345),
        );
        $repository = $this->createMock(ProductRepository::class);
        $repository->expects(self::once())
            ->method('getById')
            ->with(self::callback(
                fn (ProductId $productId): bool => $productId->value() === $product->productId()->value()
            ))
            ->willReturn($product);

        $response = $this->request('/api/products/' . $product->productId()->value(), 'GET', $repository);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $responseContent = $response->getContent();
        self::assertNotFalse($responseContent);
        self::assertSame([
            'productId' => $product->productId()->value(),
            'sku' => $product->productSku()->value(),
            'name' => $product->productName()->value(),
            'category' => 'boots',
            'price' => $product->productPrice()->value(),
            'created_at' => $product->createdAt()->value()->format('Y-m-d\TH:i:s.u\Z'),
        ], json_decode($responseContent, true, 512, JSON_THROW_ON_ERROR));
    }

    public function testReturnsNotFoundForUnknownId(): void
    {
        $repository = $this->createMock(ProductRepository::class);
        $repository->expects(self::once())->method('getById')->willReturn(null);

        self::assertSame(
            Response::HTTP_NOT_FOUND,
            $this->request('/api/products/10000000-0000-4000-8000-999999999999', 'GET', $repository)->getStatusCode()
        );
    }

    public function testReturnsBadRequestForInvalidId(): void
    {
        self::assertSame(Response::HTTP_BAD_REQUEST, $this->request('/api/products/invalid')->getStatusCode());
    }

    public function testOnlyAllowsGet(): void
    {
        self::assertSame(
            Response::HTTP_METHOD_NOT_ALLOWED,
            $this->request('/api/products/10000000-0000-4000-8000-000000000001', 'POST')->getStatusCode()
        );
    }

    private function request(
        string $path,
        string $method = 'GET',
        ?ProductRepository $repository = null
    ): Response {
        $kernel = new Kernel('test', true);
        try {
            if ($repository !== null) {
                $kernel->boot();
                $testContainer = $kernel->getContainer()->get('test.service_container');
                self::assertInstanceOf(TestContainer::class, $testContainer);
                $categoryRepository = $this->createMock(CategoryRepository::class);
                $categoryRepository->method('getById')->willReturn(
                    Category::create(
                        new CategoryId('20000000-0000-4000-8000-000000000001'),
                        new CategoryName('boots'),
                        new CategoryReference('boots'),
                        new CategoryActive(true),
                    )
                );
                $testContainer->set(
                    GetProductByIdQueryHandler::class,
                    new GetProductByIdQueryHandler(
                        new GetProductByIdApplicationService(
                            $repository,
                            new ProductResponseMapper($categoryRepository),
                        )
                    )
                );
            }

            return $kernel->handle(Request::create($path, $method));
        } finally {
            $kernel->shutdown();
        }

    }
}
