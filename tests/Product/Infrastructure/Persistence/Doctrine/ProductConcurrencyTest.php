<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Category\Application\Commands\DeleteCategory\DeleteCategoryApplicationService;
use Catalog\Category\Domain\Category;
use Catalog\Category\Domain\Exceptions\CategoryNotFoundException;
use Catalog\Category\Domain\Exceptions\InactiveCategoryException;
use Catalog\Category\Domain\ValueObjects\CategoryActive;
use Catalog\Category\Domain\ValueObjects\CategoryId;
use Catalog\Category\Domain\ValueObjects\CategoryName;
use Catalog\Category\Domain\ValueObjects\CategoryReference;
use Catalog\Category\Infrastructure\Persistence\Doctrine\CategoryDoctrineRepository;
use Catalog\Product\Application\Commands\CreateProduct\CreateProductApplicationService;
use Catalog\Product\Application\Commands\CreateProduct\ProductAlreadyCreatedException;
use Catalog\Product\Application\Commands\DeleteProduct\DeleteProductApplicationService;
use Catalog\Product\Application\Commands\UpdateProduct\UpdateProductApplicationService;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistByIdException;
use Catalog\Product\Domain\Exceptions\ProductAlreadyExistBySkuException;
use Catalog\Product\Domain\Exceptions\ProductNotFoundByIdException;
use Catalog\Product\Domain\Product;
use Catalog\Product\Domain\ValueObjects\ProductId;
use Catalog\Product\Domain\ValueObjects\ProductName;
use Catalog\Product\Domain\ValueObjects\ProductPrice;
use Catalog\Product\Domain\ValueObjects\ProductSku;
use Catalog\Product\Infrastructure\Persistence\Doctrine\ProductDoctrineRepository;
use Catalog\Shared\Infrastructure\Persistence\Doctrine\DoctrineTransactionManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class ProductConcurrencyTest extends TestCase
{
    private Kernel $kernel;
    private Connection $connection;
    private Connection $otherConnection;
    /** @var list<string> */
    private array $productIds = [];
    /** @var list<string> */
    private array $categoryIds = [];

    protected function setUp(): void
    {
        $this->kernel = new Kernel('test', true);
        $this->kernel->boot();
        $container = $this->kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $this->connection = $connection;
        $this->otherConnection = DriverManager::getConnection($connection->getParams());
        $this->otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
    }

    protected function tearDown(): void
    {
        if ($this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        if ($this->otherConnection->isTransactionActive()) {
            $this->otherConnection->rollBack();
        }
        foreach ($this->productIds as $productId) {
            $this->connection->delete('products', ['id' => $productId]);
        }
        foreach ($this->categoryIds as $categoryId) {
            $this->connection->delete('categories', ['id' => $categoryId]);
        }
        $this->otherConnection->close();
        $this->kernel->shutdown();
    }

    public function testIdenticalCreationCommittedConcurrentlyIsReportedAsAlreadyCreated(): void
    {
        $category = $this->createCategory(true);
        $product = $this->newProduct($category);
        $otherRepository = new ProductDoctrineRepository($this->otherConnection);
        $this->otherConnection->beginTransaction();
        self::assertNull($otherRepository->getById($product->productId()));

        $this->creation($this->connection)->create($product->productId(), $product->productSku(), $product->productName(), $category->categoryReference(), $product->productPrice());

        try {
            $otherRepository->save($product);
            self::fail('The insertion should conflict with the committed product.');
        } catch (ProductAlreadyExistByIdException) {
            $this->otherConnection->rollBack();
        }

        $this->expectException(ProductAlreadyCreatedException::class);
        $this->creation($this->otherConnection)->create($product->productId(), $product->productSku(), $product->productName(), $category->categoryReference(), $product->productPrice());
    }

    public function testConcurrentProductsCannotShareASku(): void
    {
        $category = $this->createCategory(true);
        $product = $this->newProduct($category);
        $otherProduct = Product::create(new ProductId($this->newProductId()), $product->productSku(), new ProductName('Other'), $category->categoryId(), new ProductPrice(200));
        $this->connection->beginTransaction();
        (new ProductDoctrineRepository($this->connection))->save($product);
        $otherRepository = new ProductDoctrineRepository($this->otherConnection);

        try {
            $otherRepository->save($otherProduct);
            self::fail('The second insertion should wait for the SKU constraint.');
        } catch (LockWaitTimeoutException) {
            self::assertTrue($this->connection->isTransactionActive());
        }

        $this->connection->commit();
        $this->expectException(ProductAlreadyExistBySkuException::class);
        $otherRepository->save($otherProduct);
    }

    public function testUpdateWaitsForDeletionAndCannotRestoreTheProduct(): void
    {
        $product = $this->saveProduct($this->createCategory(true));
        $this->connection->beginTransaction();
        (new DeleteProductApplicationService(new ProductDoctrineRepository($this->connection), new DoctrineTransactionManager($this->connection)))->delete($product->productId()->value());
        $update = $this->update($this->otherConnection);

        try {
            $update->update($product->productId()->value(), 'Updated', null, null);
            self::fail('The update should wait for the deletion.');
        } catch (LockWaitTimeoutException) {
            self::assertTrue($this->connection->isTransactionActive());
        }

        $this->connection->commit();
        try {
            $update->update($product->productId()->value(), 'Updated', null, null);
            self::fail('The deleted product cannot be updated.');
        } catch (ProductNotFoundByIdException) {
            self::assertSame('Product', $this->connection->fetchOne('SELECT name FROM products WHERE id = ?', [$product->productId()->value()]));
            self::assertNotNull($this->connection->fetchOne('SELECT deleted_at FROM products WHERE id = ?', [$product->productId()->value()]));
        }
    }

    public function testDeletionWaitsForUpdate(): void
    {
        $product = $this->saveProduct($this->createCategory(true));
        $this->connection->beginTransaction();
        $this->update($this->connection)->update($product->productId()->value(), 'Updated', null, null);
        $deletion = new DeleteProductApplicationService(new ProductDoctrineRepository($this->otherConnection), new DoctrineTransactionManager($this->otherConnection));

        try {
            $deletion->delete($product->productId()->value());
            self::fail('The deletion should wait for the update.');
        } catch (LockWaitTimeoutException) {
            self::assertTrue($this->connection->isTransactionActive());
        }

        $this->connection->commit();
        $deletion->delete($product->productId()->value());
        self::assertSame('Updated', $this->connection->fetchOne('SELECT name FROM products WHERE id = ?', [$product->productId()->value()]));
        self::assertNull((new ProductDoctrineRepository($this->connection))->getById($product->productId()));
    }

    public function testMovingWaitsForCategoryDeactivationAndRejectsInactiveCategory(): void
    {
        $product = $this->saveProduct($this->createCategory(true));
        $targetCategory = $this->createCategory(true);
        $this->connection->beginTransaction();
        self::assertTrue((new CategoryDoctrineRepository($this->connection))->update($targetCategory->update($targetCategory->categoryName(), $targetCategory->categoryReference(), new CategoryActive(false))));
        $update = $this->update($this->otherConnection);

        try {
            $update->update($product->productId()->value(), null, $targetCategory->categoryReference()->value(), null);
            self::fail('Moving should wait for the category deactivation.');
        } catch (LockWaitTimeoutException) {
            self::assertTrue($this->connection->isTransactionActive());
        }

        $this->connection->commit();
        $this->expectException(InactiveCategoryException::class);
        $update->update($product->productId()->value(), null, $targetCategory->categoryReference()->value(), null);
    }

    public function testMovingWaitsForCategoryDeletionAndRejectsDeletedCategory(): void
    {
        $product = $this->saveProduct($this->createCategory(true));
        $targetCategory = $this->createCategory(false);
        $this->connection->beginTransaction();
        (new DeleteCategoryApplicationService(new CategoryDoctrineRepository($this->connection), new ProductDoctrineRepository($this->connection), new DoctrineTransactionManager($this->connection)))->delete($targetCategory->categoryId()->value());
        $update = $this->update($this->otherConnection);

        try {
            $update->update($product->productId()->value(), null, $targetCategory->categoryReference()->value(), null);
            self::fail('Moving should wait for the category deletion.');
        } catch (LockWaitTimeoutException) {
            self::assertTrue($this->connection->isTransactionActive());
        }

        $this->connection->commit();
        $this->expectException(CategoryNotFoundException::class);
        $update->update($product->productId()->value(), null, $targetCategory->categoryReference()->value(), null);
    }

    public function testCategoryWithOnlyDeletedProductsCanBeDeleted(): void
    {
        $category = $this->createCategory(false);
        $product = $this->saveProduct($category);
        (new DeleteProductApplicationService(new ProductDoctrineRepository($this->connection), new DoctrineTransactionManager($this->connection)))->delete($product->productId()->value());

        (new DeleteCategoryApplicationService(new CategoryDoctrineRepository($this->connection), new ProductDoctrineRepository($this->connection), new DoctrineTransactionManager($this->connection)))->delete($category->categoryId()->value());

        self::assertNull((new CategoryDoctrineRepository($this->connection))->getById($category->categoryId()));
    }

    private function creation(Connection $connection): CreateProductApplicationService
    {
        return new CreateProductApplicationService(new ProductDoctrineRepository($connection), new CategoryDoctrineRepository($connection), new DoctrineTransactionManager($connection));
    }

    private function update(Connection $connection): UpdateProductApplicationService
    {
        return new UpdateProductApplicationService(new ProductDoctrineRepository($connection), new CategoryDoctrineRepository($connection), new DoctrineTransactionManager($connection));
    }

    private function saveProduct(Category $category): Product
    {
        $product = $this->newProduct($category);
        (new ProductDoctrineRepository($this->connection))->save($product);

        return $product;
    }

    private function newProduct(Category $category): Product
    {
        return Product::create(
            new ProductId($this->newProductId()),
            new ProductSku('concurrent-' . bin2hex(random_bytes(6))),
            new ProductName('Product'),
            $category->categoryId(),
            new ProductPrice(100),
        );
    }

    private function newProductId(): string
    {
        $productId = 'b0000000-0000-4000-8000-' . bin2hex(random_bytes(6));
        $this->productIds[] = $productId;

        return $productId;
    }

    private function createCategory(bool $active): Category
    {
        $category = Category::create(
            new CategoryId('a0000000-0000-4000-8000-' . bin2hex(random_bytes(6))),
            new CategoryName('Concurrent'),
            new CategoryReference('concurrent-' . bin2hex(random_bytes(6))),
            new CategoryActive($active),
        );
        (new CategoryDoctrineRepository($this->connection))->save($category);
        $this->categoryIds[] = $category->categoryId()->value();

        return $category;
    }
}
