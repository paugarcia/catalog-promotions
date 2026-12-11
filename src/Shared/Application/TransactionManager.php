<?php

declare(strict_types=1);

namespace Catalog\Shared\Application;

interface TransactionManager
{
    /** @param callable(): void $operation */
    public function run(callable $operation): void;
}

