<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class ProductDiscountDoctrineRepositoryTest extends TestCase
{
    public function testPersistsAndReadsDiscounts(): void
    {
        $categoryId = new CategoryId(sprintf('40000000-0000-4000-8000-%012d', random_int(1, 999999999999)));
        $category = Category::create(
            $categoryId,
            new CategoryName('Discount test category'),
            new CategoryReference('discount-' . bin2hex(random_bytes(6))),
            new CategoryActive(true),
        );
        $discount = ProductDiscount::create(new DiscountPercentage(12), null, $categoryId);
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $repository = $container->get(ProductDiscountRepository::class);
        $categoryRepository = $container->get(CategoryRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');

        self::assertInstanceOf(ProductDiscountRepository::class, $repository);
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        self::assertInstanceOf(Connection::class, $connection);

        try {
            $categoryRepository->save($category);
            $repository->save($discount);

            $savedDiscounts = array_filter(
                $repository->getAll(),
                static fn (ProductDiscount $savedDiscount): bool => $savedDiscount->categoryId()?->value()
                    === $categoryId->value()
            );

            self::assertCount(1, $savedDiscounts);
            self::assertSame($discount->toArray(), array_values($savedDiscounts)[0]->toArray());
        } finally {
            $connection->delete('product_discounts', ['category_id' => $categoryId->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $kernel->shutdown();
        }
    }
}
