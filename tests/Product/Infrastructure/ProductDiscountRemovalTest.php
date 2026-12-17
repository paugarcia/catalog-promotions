<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure;

use App\Kernel;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProductDiscountRemovalTest extends TestCase
{
    private Kernel $kernel;

    protected function setUp(): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();
    }

    protected function tearDown(): void
    {
        $this->kernel->shutdown();
    }

    public function testMigratedDatabaseHasNoProductDiscountsTable(): void
    {
        $container = $this->kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);

        self::assertFalse($connection->createSchemaManager()->tablesExist(['product_discounts']));
    }

    public function testProductsWithDiscountsRouteNoLongerExists(): void
    {
        $response = $this->kernel->handle(Request::create('/api/products-with-discounts'));

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }
}
