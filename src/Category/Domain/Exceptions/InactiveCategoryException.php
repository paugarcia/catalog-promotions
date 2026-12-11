<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

use Catalog\Category\Domain\ValueObjects\CategoryReference;

final class InactiveCategoryException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'Category with reference %s is inactive.';

    public function __construct(CategoryReference $categoryReference)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $categoryReference->value()));
    }
}
