<?php

declare(strict_types=1);

namespace App\Tests\Category\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Schema\Schema;
use DoctrineMigrations\Version20261202141400;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class CategoryLifecycleMigrationTest extends TestCase
{
    public function testExistingCategoriesReceiveUtcMigrationTime(): void
    {
        require_once dirname(__DIR__, 5) . '/migrations/Version20261202141400.php';
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);

        try {
            $connection->executeStatement('CREATE TEMPORARY TABLE categories (id CHAR(36) NOT NULL PRIMARY KEY, name TEXT NOT NULL, reference VARCHAR(700) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_bin NOT NULL, active TINYINT(1) NOT NULL, UNIQUE KEY uniq_categories_reference (reference)) ENGINE=InnoDB');
            $connection->executeStatement("INSERT INTO categories (id, name, reference, active) VALUES ('10000000-0000-4000-8000-000000000001', 'Existing', 'existing', 1)");
            $before = $connection->fetchOne('SELECT UTC_TIMESTAMP(6)');
            self::assertIsString($before);

            $migration = new Version20261202141400($connection, new NullLogger());
            $migration->up(new Schema());
            foreach ($migration->getSql() as $query) {
                $connection->executeStatement($query->getStatement());
            }

            $after = $connection->fetchOne('SELECT UTC_TIMESTAMP(6)');
            $row = $connection->fetchAssociative('SELECT created_at, updated_at, deleted_at FROM categories WHERE reference = ?', ['existing']);
            self::assertIsString($after);
            self::assertNotFalse($row);
            self::assertIsString($row['created_at']);
            self::assertGreaterThanOrEqual($before, $row['created_at']);
            self::assertLessThanOrEqual($after, $row['created_at']);
            self::assertSame($row['created_at'], $row['updated_at']);
            self::assertNull($row['deleted_at']);
        } finally {
            $connection->executeStatement('DROP TEMPORARY TABLE IF EXISTS categories');
            $kernel->shutdown();
        }
    }
}

