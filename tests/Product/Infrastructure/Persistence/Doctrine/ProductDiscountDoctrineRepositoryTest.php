<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class ProductDiscountDoctrineRepositoryTest extends TestCase
{
    public function testPersistsAndReadsDiscounts(): void
    {
        $productSku = new ProductSku('discount-test-' . bin2hex(random_bytes(6)));
        $discount = ProductDiscount::create(new DiscountPercentage(12), $productSku, null);
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $repository = $container->get(ProductDiscountRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');

        self::assertInstanceOf(ProductDiscountRepository::class, $repository);
        self::assertInstanceOf(Connection::class, $connection);

        try {
            $repository->save($discount);

            $savedDiscounts = array_filter(
                $repository->getAll(),
                static fn (ProductDiscount $savedDiscount): bool => $savedDiscount->productSku()?->value() === $productSku->value()
            );

            self::assertCount(1, $savedDiscounts);
            self::assertSame($discount->toArray(), array_values($savedDiscounts)[0]->toArray());
        } finally {
            $connection->delete('product_discounts', ['sku' => $productSku->value()]);
            $kernel->shutdown();
        }
    }
}
