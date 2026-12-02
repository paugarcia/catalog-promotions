<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

use Catalog\Category\Domain\ValueObjects\CategoryId;

final class CategoryAlreadyExistByIdException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'A category with id %s already exists.';

    public function __construct(CategoryId $categoryId)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $categoryId->value()));
    }
}
