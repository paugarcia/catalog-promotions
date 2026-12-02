<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

final class InvalidCategoryNameException extends \DomainException
{
    public const string MESSAGE = "Invalid category name, can't be empty.";

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}
