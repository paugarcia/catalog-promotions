<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Category\Application\Commands\DeleteCategory\DeleteCategoryApplicationService;
use Catalog\Category\Application\Commands\UpdateCategory\UpdateCategoryApplicationService;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\CategoryAlreadyExistByReferenceException;
use Catalog\Category\Domain\Exceptions\CategoryWithProductsCannotBeDeletedException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Category\Infrastructure\Persistence\Doctrine\CategoryDoctrineRepository;
use Catalog\Product\Application\Commands\CreateProduct\CreateProductApplicationService;
use Catalog\Product\Application\Commands\SaveProductDiscount\SaveProductDiscountApplicationService;
use Catalog\Product\Domain\ValueObjects\DiscountPercentage;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Product\Infrastructure\Persistence\Doctrine\ProductDoctrineRepository;
use Catalog\Product\Infrastructure\Persistence\Doctrine\ProductDiscountDoctrineRepository;
use Catalog\Shared\Infrastructure\Persistence\Doctrine\DoctrineTransactionManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class CategoryConcurrencyTest extends TestCase
{
    public function testReferenceLockDoesNotBlockAnotherCategory(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $otherConnection = DriverManager::getConnection($connection->getParams());
        $firstId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $secondId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $firstReference = new CategoryReference('lock-' . bin2hex(random_bytes(6)));
        $secondReference = new CategoryReference('lock-' . bin2hex(random_bytes(6)));
        $repository = new CategoryDoctrineRepository($connection);

        try {
            $repository->save(Category::create($firstId, new CategoryName('First'), $firstReference, new CategoryActive(true)));
            $repository->save(Category::create($secondId, new CategoryName('Second'), $secondReference, new CategoryActive(true)));
            $connection->beginTransaction();
            self::assertNotNull($repository->getByReferenceForUpdate($firstReference));
            $otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $otherConnection->beginTransaction();
            self::assertNotNull((new CategoryDoctrineRepository($otherConnection))->getByIdForUpdate($secondId));
        } finally {
            if ($otherConnection->isTransactionActive()) {
                $otherConnection->rollBack();
            }
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->delete('categories', ['id' => $firstId->value()]);
            $connection->delete('categories', ['id' => $secondId->value()]);
            $otherConnection->close();
            $kernel->shutdown();
        }
    }

    public function testPartialUpdatePreservesConcurrentDeactivation(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $otherConnection = DriverManager::getConnection($connection->getParams());
        $categoryId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $reference = new CategoryReference('concurrent-' . bin2hex(random_bytes(6)));
        $repository = new CategoryDoctrineRepository($connection);
        $category = Category::create($categoryId, new CategoryName('Original'), $reference, new CategoryActive(true));

        try {
            $repository->save($category);
            $connection->beginTransaction();
            self::assertTrue($repository->update($category->update($category->categoryName(), $reference, new CategoryActive(false))));
            $otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $update = new UpdateCategoryApplicationService(new CategoryDoctrineRepository($otherConnection), new DoctrineTransactionManager($otherConnection));
            try {
                $update->update($categoryId->value(), 'Updated', null, null);
                self::fail('The partial update should wait for the concurrent deactivation.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $connection->commit();
            $update->update($categoryId->value(), 'Updated', null, null);
            $updatedCategory = $repository->getById($categoryId);
            self::assertNotNull($updatedCategory);
            self::assertSame('Updated', $updatedCategory->categoryName()->value());
            self::assertFalse($updatedCategory->isActive());
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $otherConnection->close();
            $kernel->shutdown();
        }
    }

    public function testProductCreationRejectsCategoryDeactivatedByConcurrentTransaction(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $otherConnection = DriverManager::getConnection($connection->getParams());
        $categoryId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $reference = new CategoryReference('concurrent-' . bin2hex(random_bytes(6)));
        $repository = new CategoryDoctrineRepository($connection);
        $category = Category::create($categoryId, new CategoryName('Concurrent'), $reference, new CategoryActive(true));
        $productId = new ProductId('b0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));

        try {
            $repository->save($category);
            $connection->beginTransaction();
            self::assertTrue($repository->update($category->update($category->categoryName(), $reference, new CategoryActive(false))));
            $otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $creation = new CreateProductApplicationService(new ProductDoctrineRepository($otherConnection), new CategoryDoctrineRepository($otherConnection), new DoctrineTransactionManager($otherConnection));
            try {
                $creation->create($productId, new ProductSku('concurrent-' . bin2hex(random_bytes(6))), new ProductName('Product'), $reference, new ProductPrice(100));
                self::fail('Product creation should wait for deactivation.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $discount = new SaveProductDiscountApplicationService(new ProductDiscountDoctrineRepository($otherConnection), new CategoryDoctrineRepository($otherConnection), new DoctrineTransactionManager($otherConnection));
            try {
                $discount->save(new DiscountPercentage(10), null, $reference);
                self::fail('Discount creation should wait for deactivation.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $connection->commit();
            try {
                $discount->save(new DiscountPercentage(10), null, $reference);
                self::fail('Discount creation should reject the inactive category.');
            } catch (InactiveCategoryException) {
                self::assertFalse($repository->getById($categoryId)?->isActive());
            }
            $this->expectException(InactiveCategoryException::class);
            $creation->create($productId, new ProductSku('concurrent-' . bin2hex(random_bytes(6))), new ProductName('Product'), $reference, new ProductPrice(100));
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->delete('products', ['id' => $productId->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $otherConnection->close();
            $kernel->shutdown();
        }
    }

    public function testConcurrentCategoriesCannotShareAReference(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $otherConnection = DriverManager::getConnection($connection->getParams());
        $reference = new CategoryReference('concurrent-' . bin2hex(random_bytes(6)));
        $category = Category::create(new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6))), new CategoryName('First'), $reference, new CategoryActive(true));
        $otherCategory = Category::create(new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6))), new CategoryName('Second'), $reference, new CategoryActive(true));

        try {
            $connection->beginTransaction();
            (new CategoryDoctrineRepository($connection))->save($category);
            $otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $otherRepository = new CategoryDoctrineRepository($otherConnection);
            try {
                $otherRepository->save($otherCategory);
                self::fail('The second insertion should wait for the reference constraint.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $connection->commit();
            $this->expectException(CategoryAlreadyExistByReferenceException::class);
            $otherRepository->save($otherCategory);
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->delete('categories', ['id' => $otherCategory->categoryId()->value()]);
            $connection->delete('categories', ['id' => $category->categoryId()->value()]);
            $otherConnection->close();
            $kernel->shutdown();
        }
    }

    public function testDeletionWaitsForProductCreationAndRejectsCategoryWithProducts(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $otherConnection = DriverManager::getConnection($connection->getParams());
        $categoryId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $reference = new CategoryReference('concurrent-' . bin2hex(random_bytes(6)));
        $categoryRepository = new CategoryDoctrineRepository($connection);
        $category = Category::create($categoryId, new CategoryName('Concurrent'), $reference, new CategoryActive(true));
        $productId = new ProductId('b0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));

        try {
            $categoryRepository->save($category);
            $connection->beginTransaction();
            $creation = new CreateProductApplicationService(new ProductDoctrineRepository($connection), $categoryRepository, new DoctrineTransactionManager($connection));
            $creation->create($productId, new ProductSku('concurrent-' . bin2hex(random_bytes(6))), new ProductName('Product'), $reference, new ProductPrice(100));
            $otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $otherCategoryRepository = new CategoryDoctrineRepository($otherConnection);
            $newReference = new CategoryReference('renamed-' . bin2hex(random_bytes(6)));
            $renamedCategory = $category->update($category->categoryName(), $newReference, new CategoryActive(true));
            try {
                $otherCategoryRepository->update($renamedCategory);
                self::fail('Changing the reference should wait for product creation.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }
            $deactivatedCategory = $category->update($category->categoryName(), $reference, new CategoryActive(false));
            try {
                $otherCategoryRepository->update($deactivatedCategory);
                self::fail('Deactivation should wait for product creation.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }
            $deletion = new DeleteCategoryApplicationService($otherCategoryRepository, new ProductDoctrineRepository($otherConnection), new DoctrineTransactionManager($otherConnection));

            try {
                $deletion->delete($categoryId->value());
                self::fail('Deletion should wait for product creation.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $connection->commit();
            self::assertTrue($categoryRepository->update($renamedCategory));
            self::assertTrue($categoryRepository->update($renamedCategory->update($renamedCategory->categoryName(), $newReference, new CategoryActive(false))));
            $this->expectException(CategoryWithProductsCannotBeDeletedException::class);
            $deletion->delete($categoryId->value());
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->delete('products', ['id' => $productId->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $otherConnection->close();
            $kernel->shutdown();
        }
    }

    public function testProductCreationWaitsForDeletionAndRejectsDeletedCategory(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $otherConnection = DriverManager::getConnection($connection->getParams());
        $categoryId = new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));
        $reference = new CategoryReference('concurrent-' . bin2hex(random_bytes(6)));
        $categoryRepository = new CategoryDoctrineRepository($connection);
        $category = Category::create($categoryId, new CategoryName('Concurrent'), $reference, new CategoryActive(false));
        $productId = new ProductId('b0000000-0000-4000-8000-' . bin2hex(random_bytes(6)));

        try {
            $categoryRepository->save($category);
            $connection->beginTransaction();
            $deletion = new DeleteCategoryApplicationService($categoryRepository, new ProductDoctrineRepository($connection), new DoctrineTransactionManager($connection));
            $deletion->delete($categoryId->value());
            $otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $creation = new CreateProductApplicationService(new ProductDoctrineRepository($otherConnection), new CategoryDoctrineRepository($otherConnection), new DoctrineTransactionManager($otherConnection));

            try {
                $creation->create($productId, new ProductSku('concurrent-' . bin2hex(random_bytes(6))), new ProductName('Product'), $reference, new ProductPrice(100));
                self::fail('Product creation should wait for the category lock.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $otherCategoryRepository = new CategoryDoctrineRepository($otherConnection);
            $updatedCategory = $category->update(new CategoryName('Updated'), $reference, new CategoryActive(false));
            try {
                $otherCategoryRepository->update($updatedCategory);
                self::fail('Category update should wait for deletion.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $discount = new SaveProductDiscountApplicationService(new ProductDiscountDoctrineRepository($otherConnection), new CategoryDoctrineRepository($otherConnection), new DoctrineTransactionManager($otherConnection));
            try {
                $discount->save(new DiscountPercentage(10), null, $reference);
                self::fail('Discount creation should wait for the category lock.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($connection->isTransactionActive());
            }

            $connection->commit();
            self::assertFalse($otherCategoryRepository->update($updatedCategory));
            try {
                $discount->save(new DiscountPercentage(10), null, $reference);
                self::fail('Discount creation should reject the deleted category.');
            } catch (CategoryNotFoundException) {
                self::assertNull($categoryRepository->getById($categoryId));
            }
            $this->expectException(CategoryNotFoundException::class);
            $creation->create($productId, new ProductSku('concurrent-' . bin2hex(random_bytes(6))), new ProductName('Product'), $reference, new ProductPrice(100));
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->delete('products', ['id' => $productId->value()]);
            $connection->delete('categories', ['id' => $categoryId->value()]);
            $otherConnection->close();
            $kernel->shutdown();
        }
    }
}

