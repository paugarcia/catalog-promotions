<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\Exceptions;

final class InvalidDiscountPercentageException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'Invalid percentage (%s), must be between %d and %d.';

    public function __construct(int $percentage, int $minPercentage, int $maxPercentage)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $percentage, $minPercentage, $maxPercentage));
    }
}
