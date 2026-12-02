<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

use Catalog\Category\Domain\ValueObjects\CategoryReference;

final class CategoryAlreadyExistByReferenceException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'A category with reference %s already exists.';

    public function __construct(CategoryReference $categoryReference)
    {
        parent::__construct(
            sprintf(self::MESSAGE_TEMPLATE, $categoryReference->value())
        );
    }
}
