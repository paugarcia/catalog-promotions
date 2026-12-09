<?php

declare(strict_types=1);

namespace Catalog\Category\Application\Commands\CreateCategory;

final class CategoryAlreadyCreatedException extends \RuntimeException
{
    public const string MESSAGE = 'The category already exists with the same data.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}

