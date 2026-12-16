<?php

declare(strict_types=1);

namespace App\Tests\Product\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261216102331;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class ProductLifecycleMigrationTest extends TestCase
{
    public function testExistingProductsReceiveUtcMigrationTimeAndDeletedSkusCanBeReused(): void
    {
        require_once dirname(__DIR__, 5) . '/migrations/Version20261216102331.php';
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);

        try {
            $connection->executeStatement('CREATE TEMPORARY TABLE products (id CHAR(36) NOT NULL PRIMARY KEY, sku VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL, name TEXT NOT NULL, category_id CHAR(36) NOT NULL, price BIGINT UNSIGNED NOT NULL, UNIQUE KEY uniq_products_sku (sku)) ENGINE=InnoDB');
            $connection->executeStatement("INSERT INTO products (id, sku, name, category_id, price) VALUES ('10000000-0000-4000-8000-000000000001', 'existing', 'Existing', '20000000-0000-4000-8000-000000000001', 100)");
            $before = $connection->fetchOne('SELECT UTC_TIMESTAMP(6)');
            self::assertIsString($before);

            $migration = new Version20261216102331($connection, new NullLogger());
            $migration->up(new Schema());
            foreach ($migration->getSql() as $query) {
                $connection->executeStatement($query->getStatement());
            }

            $after = $connection->fetchOne('SELECT UTC_TIMESTAMP(6)');
            $row = $connection->fetchAssociative('SELECT created_at, updated_at, deleted_at, active_sku FROM products WHERE sku = ?', ['existing']);
            self::assertIsString($after);
            self::assertNotFalse($row);
            self::assertIsString($row['created_at']);
            self::assertGreaterThanOrEqual($before, $row['created_at']);
            self::assertLessThanOrEqual($after, $row['created_at']);
            self::assertSame($row['created_at'], $row['updated_at']);
            self::assertNull($row['deleted_at']);
            self::assertSame('existing', $row['active_sku']);

            $insertReusingProduct = static fn (): int|string => $connection->executeStatement("INSERT INTO products (id, sku, name, category_id, price, created_at, updated_at) VALUES ('10000000-0000-4000-8000-000000000002', 'existing', 'Reusing', '20000000-0000-4000-8000-000000000001', 100, UTC_TIMESTAMP(6), UTC_TIMESTAMP(6))");
            try {
                $insertReusingProduct();
                self::fail('A non-deleted SKU must stay unique.');
            } catch (UniqueConstraintViolationException) {
            }

            $connection->executeStatement("UPDATE products SET deleted_at = UTC_TIMESTAMP(6) WHERE sku = 'existing'");
            $insertReusingProduct();
            self::assertEquals(2, $connection->fetchOne("SELECT COUNT(*) FROM products WHERE sku = 'existing'"));
        } finally {
            $connection->executeStatement('DROP TEMPORARY TABLE IF EXISTS products');
            $kernel->shutdown();
        }
    }
}
