<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

use Catalog\Category\Domain\ValueObjects\CategoryId;

final class CategoryNotFoundByIdException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'Category with id %s does not exist.';

    public function __construct(CategoryId $categoryId)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $categoryId->value()));
    }
}

