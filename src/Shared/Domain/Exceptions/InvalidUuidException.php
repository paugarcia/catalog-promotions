<?php

declare(strict_types=1);

namespace Catalog\Shared\Domain\Exceptions;

final class InvalidUuidException extends \DomainException
{
    public const string MESSAGE_TEMPLATE = 'Invalid UUID: "%s".';

    public function __construct(string $uuid)
    {
        parent::__construct(sprintf(self::MESSAGE_TEMPLATE, $uuid));
    }
}
