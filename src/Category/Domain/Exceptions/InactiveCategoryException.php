<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

use Catalog\Category\Domain\ValueObjects\CategoryReference;

final class InactiveCategoryException extends \DomainException
{
    public function __construct(CategoryReference $categoryReference)
    {
        parent::__construct(sprintf('Category with reference %s is inactive.', $categoryReference->value()));
    }
}

