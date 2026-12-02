<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Http;

use App\Kernel;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class GetProductsWithDiscountsTest extends TestCase
{
    public function testReturnsProductsThroughTheHttpRoute(): void
    {
        $kernel = new Kernel('test', true);
        try {
            $response = $kernel->handle(Request::create('/api/products-with-discounts?filterByCategory=boots', 'GET'));
            self::assertSame(Response::HTTP_OK, $response->getStatusCode());
            $responseContent = $response->getContent();
            self::assertNotFalse($responseContent);
            $products = json_decode($responseContent, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($products);
            self::assertCount(3, $products);
            self::assertSame(['boots', 'boots', 'boots'], array_column($products, 'category'));
        } finally {
            $kernel->shutdown();
        }
    }

    public function testRejectsPost(): void
    {
        $kernel = new Kernel('test', true);
        try {
            $response = $kernel->handle(Request::create('/api/products-with-discounts', 'POST'));
            self::assertSame(Response::HTTP_METHOD_NOT_ALLOWED, $response->getStatusCode());
        } finally {
            $kernel->shutdown();
        }
    }

    public function testRejectsNonStringCategoryFilter(): void
    {
        $kernel = new Kernel('test', true);
        try {
            $response = $kernel->handle(
                Request::create('/api/products-with-discounts', 'GET', ['filterByCategory' => false])
            );

            self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        } finally {
            $kernel->shutdown();
        }
    }
}
