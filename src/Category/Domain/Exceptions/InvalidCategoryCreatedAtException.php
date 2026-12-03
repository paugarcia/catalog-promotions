<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

final class InvalidCategoryCreatedAtException extends \DomainException
{
    public const string MESSAGE = 'Category creation date cannot be in the future.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}

