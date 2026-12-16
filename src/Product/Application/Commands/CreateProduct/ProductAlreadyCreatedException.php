<?php

declare(strict_types=1);

namespace Catalog\Product\Application\Commands\CreateProduct;

final class ProductAlreadyCreatedException extends \RuntimeException
{
    public const string MESSAGE = 'The product already exists with the same data.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
