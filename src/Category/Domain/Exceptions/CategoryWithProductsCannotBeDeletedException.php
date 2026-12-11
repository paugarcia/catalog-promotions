<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

final class CategoryWithProductsCannotBeDeletedException extends \DomainException
{
    public const string MESSAGE = 'A category with products cannot be deleted.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}

