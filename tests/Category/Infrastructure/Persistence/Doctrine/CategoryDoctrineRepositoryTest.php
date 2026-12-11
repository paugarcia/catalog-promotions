<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByIdException;
use Catalog\Category\Domain\Repository\CategoryRepository;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Category\Infrastructure\Persistence\Doctrine\CategoryDoctrineRepository;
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

            $storedCategory = $repository->getById($category->categoryId());
            self::assertNotNull($storedCategory);
            self::assertSame($category->toArray(), $storedCategory->toArray());
            self::assertEquals($category->createdAt()->value(), $storedCategory->createdAt()->value());
            self::assertSame(
                $category->toArray(),
                $repository->getByReference($category->categoryReference())?->toArray()
            );
        } finally {
            $connection->delete('categories', ['id' => $category->categoryId()->value()]);
            $kernel->shutdown();
        }
    }

    public function testRejectsDeletingCategoryNotMarkedAsDeleted(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::never())->method('executeStatement');
        $category = Category::create(
            new CategoryId('50000000-0000-4000-8000-000000000001'),
            new CategoryName('Inactive category'),
            new CategoryReference('inactive-category'),
            new CategoryActive(false),
        );

        $this->expectException(\LogicException::class);
        (new CategoryDoctrineRepository($connection))->delete($category);
    }

    public function testDeletedCategoryIsHiddenButItsReferenceCanBeReused(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $repository = $container->get(CategoryRepository::class);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(CategoryRepository::class, $repository);
        self::assertInstanceOf(Connection::class, $connection);

        $reference = new CategoryReference('deleted-' . bin2hex(random_bytes(6)));
        $category = Category::create(new CategoryId('60000000-0000-4000-8000-' . bin2hex(random_bytes(6))), new CategoryName('Original'), $reference, new CategoryActive(false));
        $replacement = Category::create(new CategoryId('60000000-0000-4000-8000-' . bin2hex(random_bytes(6))), new CategoryName('Replacement'), $reference, new CategoryActive(true));

        try {
            $repository->save($category);
            $connection->update('categories', ['deleted_at' => '2026-01-01 00:00:00'], ['id' => $category->categoryId()->value()]);

            self::assertNull($repository->getById($category->categoryId()));
            self::assertNull($repository->getByReference($reference));
            self::assertNotContains($category->categoryId()->value(), array_map(static fn (Category $item): string => $item->categoryId()->value(), $repository->getAll()));

            $repository->save($replacement);
            self::assertSame($replacement->categoryId()->value(), $repository->getByReference($reference)?->categoryId()->value());

            $this->expectException(CategoryAlreadyExistByIdException::class);
            $repository->save($category);
        } finally {
            $connection->delete('categories', ['id' => $replacement->categoryId()->value()]);
            $connection->delete('categories', ['id' => $category->categoryId()->value()]);
            $kernel->shutdown();
        }
    }

    public function testUpdatePreservesIdentityAndCreationTime(): void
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
            new CategoryId('60000000-0000-4000-8000-' . bin2hex(random_bytes(6))),
            new CategoryName('Original'),
            new CategoryReference('update-' . bin2hex(random_bytes(6))),
            new CategoryActive(true),
        );

        try {
            $repository->save($category);
            $before = $connection->fetchAssociative('SELECT created_at, updated_at FROM categories WHERE id = ?', [$category->categoryId()->value()]);
            self::assertNotFalse($before);
            self::assertTrue($repository->update($category));
            self::assertSame($before, $connection->fetchAssociative('SELECT created_at, updated_at FROM categories WHERE id = ?', [$category->categoryId()->value()]));

            $updated = $category->update(new CategoryName('Updated'), new CategoryReference('new-' . bin2hex(random_bytes(6))), new CategoryActive(false));
            self::assertTrue($repository->update($updated));
            $after = $connection->fetchAssociative('SELECT created_at, updated_at FROM categories WHERE id = ?', [$category->categoryId()->value()]);
            self::assertNotFalse($after);
            self::assertSame($before['created_at'], $after['created_at']);
            self::assertNotSame($before['updated_at'], $after['updated_at']);
            $stored = $repository->getById($category->categoryId());
            self::assertNotNull($stored);
            self::assertSame($updated->toArray(), $stored->toArray());
            self::assertEquals($category->createdAt()->value(), $stored->createdAt()->value());

            $connection->update('categories', ['deleted_at' => '2026-01-01 00:00:00'], ['id' => $category->categoryId()->value()]);
            self::assertFalse($repository->update($updated));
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
