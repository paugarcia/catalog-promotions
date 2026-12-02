<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Product\Domain\ProductDiscount;
use Catalog\Product\Domain\Repository\ProductDiscountRepository;
use Catalog\Product\Domain\Repository\ProductRepository;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class CategoryDoctrineRepositoryTest extends TestCase
{
    public function testPersistsAndReadsCategory(): void
    {
        $category = Category::create(
            new CategoryId(sprintf('50000000-0000-4000-8000-%012d', random_int(1, 999999999999))),
            new CategoryName('Persistent category'),
            new CategoryReference('category-' . bin2hex(random_bytes(6))),
            new CategoryActive(false),
        );
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $repository = $container->get(CategoryRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');

        self::assertInstanceOf(CategoryRepository::class, $repository);
        self::assertInstanceOf(Connection::class, $connection);

        try {
            $repository->save($category);

            self::assertSame($category->toArray(), $repository->getById($category->categoryId())?->toArray());
            self::assertSame(
                $category->toArray(),
                $repository->getByReference($category->categoryReference())?->toArray()
            );
        } finally {
            $connection->delete('categories', ['id' => $category->categoryId()->value()]);
            $kernel->shutdown();
        }
    }

    public function testMigrationSeedsCategoryReferencesAndLinksExistingRecords(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $categoryRepository = $container->get(CategoryRepository::class);
        $productRepository = $container->get(ProductRepository::class);
        $discountRepository = $container->get(ProductDiscountRepository::class);
        self::assertInstanceOf(CategoryRepository::class, $categoryRepository);
        self::assertInstanceOf(ProductRepository::class, $productRepository);
        self::assertInstanceOf(ProductDiscountRepository::class, $discountRepository);

        try {
            $category = $categoryRepository->getByReference(new CategoryReference('boots'));

            self::assertNotNull($category);
            self::assertSame(
                ['000001', '000002', '000003'],
                array_keys($productRepository->getByCategoryId($category->categoryId()))
            );
            self::assertContains(
                $category->categoryId()->value(),
                array_map(
                    static fn (ProductDiscount $discount): ?string => $discount->categoryId()?->value(),
                    $discountRepository->getAll()
                )
            );
        } finally {
            $kernel->shutdown();
        }
    }
}
