<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Persistence\Doctrine;

use App\Kernel;
use Catalog\Shared\Infrastructure\Persistence\Doctrine\DoctrineTransactionManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\Test\TestContainer;

final class DoctrineTransactionManagerTest extends TestCase
{
    public function testCategoryLockBlocksAnotherTransactionUntilRelease(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $otherConnection = DriverManager::getConnection($connection->getParams());
        $categoryId = '70000000-0000-4000-8000-' . bin2hex(random_bytes(6));

        try {
            $connection->executeStatement(
                'INSERT INTO categories (id, name, reference, active, created_at, updated_at) VALUES (?, ?, ?, 0, UTC_TIMESTAMP(6), UTC_TIMESTAMP(6))',
                [$categoryId, 'Lock test', $categoryId],
            );
            $connection->beginTransaction();
            $connection->fetchAssociative('SELECT * FROM categories WHERE id = ? FOR UPDATE', [$categoryId]);
            $otherConnection->executeStatement('SET SESSION innodb_lock_wait_timeout = 1');
            $otherConnection->beginTransaction();

            try {
                $otherConnection->executeStatement('UPDATE categories SET name = ? WHERE id = ?', ['Waiting', $categoryId]);
                self::fail('The second transaction should wait for the category lock.');
            } catch (LockWaitTimeoutException) {
                self::assertTrue($otherConnection->isTransactionActive());
            }

            $otherConnection->rollBack();
            $connection->commit();
            self::assertSame(1, $otherConnection->executeStatement('UPDATE categories SET name = ? WHERE id = ?', ['Updated', $categoryId]));
        } finally {
            if ($otherConnection->isTransactionActive()) {
                $otherConnection->rollBack();
            }
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $connection->delete('categories', ['id' => $categoryId]);
            $otherConnection->close();
            $kernel->shutdown();
        }
    }

    public function testRollsBackChangesWhenOperationFails(): void
    {
        $kernel = new Kernel('test', true);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(TestContainer::class, $container);
        $connection = $container->get('doctrine.dbal.default_connection');
        self::assertInstanceOf(Connection::class, $connection);
        $categoryId = '70000000-0000-4000-8000-' . bin2hex(random_bytes(6));

        try {
            try {
                (new DoctrineTransactionManager($connection))->run(function () use ($connection, $categoryId): void {
                    $connection->executeStatement(
                        'INSERT INTO categories (id, name, reference, active, created_at, updated_at) VALUES (?, ?, ?, 1, UTC_TIMESTAMP(6), UTC_TIMESTAMP(6))',
                        [$categoryId, 'Transaction test', $categoryId],
                    );
                    throw new \RuntimeException('Rollback test');
                });
                self::fail('The exception should propagate.');
            } catch (\RuntimeException $exception) {
                self::assertSame('Rollback test', $exception->getMessage());
            }

            self::assertFalse($connection->fetchOne('SELECT 1 FROM categories WHERE id = ?', [$categoryId]));
        } finally {
            $connection->delete('categories', ['id' => $categoryId]);
            $kernel->shutdown();
        }
    }
}

