<?php

declare(strict_types=1);

namespace App\Tests\Shared\TestInfrastructure;

use Catalog\Shared\Application\TransactionManager;

final class ImmediateTransactionManager implements TransactionManager
{
    public function run(callable $operation): void
    {
        $operation();
    }
}

