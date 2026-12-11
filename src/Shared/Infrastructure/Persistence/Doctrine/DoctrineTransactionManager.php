<?php

declare(strict_types=1);

namespace Catalog\Shared\Infrastructure\Persistence\Doctrine;

use Catalog\Shared\Application\TransactionManager;
use Doctrine\DBAL\Connection;

final readonly class DoctrineTransactionManager implements TransactionManager
{
    public function __construct(private Connection $connection)
    {
    }

    public function run(callable $operation): void
    {
        $this->connection->transactional(static function () use ($operation): void {
            $operation();
        });
    }
}

