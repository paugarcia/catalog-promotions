<?php

declare(strict_types=1);

namespace Catalog\Category\Domain\ValueObjects;

use Catalog\Category\Domain\Exceptions\InvalidCategoryReferenceException;
use Catalog\Shared\Domain\ValueObjects\StringValueObject;

final readonly class CategoryReference extends StringValueObject
{
    public function __construct(string $reference)
    {
        parent::__construct($reference);

        if (trim($reference) === '') {
            throw new InvalidCategoryReferenceException(InvalidCategoryReferenceException::EMPTY_REASON);
        }

        if (preg_match('//u', $reference) !== 1) {
            throw new InvalidCategoryReferenceException(InvalidCategoryReferenceException::INVALID_UTF8_REASON);
        }

        $referenceLength = iconv_strlen($reference, 'UTF-8');

        if ($referenceLength === false) {
            throw new InvalidCategoryReferenceException(InvalidCategoryReferenceException::INVALID_UTF8_REASON);
        }

        if ($referenceLength > 700) {
            throw new InvalidCategoryReferenceException(InvalidCategoryReferenceException::TOO_LONG_REASON);
        }
    }
}
