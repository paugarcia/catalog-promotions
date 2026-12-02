<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\Exceptions;

final class InvalidCategoryReferenceException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'Invalid category reference: %s.';
    public const string EMPTY_REASON = "can't be empty";
    public const string INVALID_UTF8_REASON = 'must be valid UTF-8';
    public const string TOO_LONG_REASON = 'must not exceed 700 characters';

    public function __construct(string $reason)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $reason));
    }
}
