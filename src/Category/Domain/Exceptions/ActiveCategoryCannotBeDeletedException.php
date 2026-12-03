<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

final class ActiveCategoryCannotBeDeletedException extends \DomainException
{
    public const string MESSAGE = 'An active category cannot be deleted.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }
}

