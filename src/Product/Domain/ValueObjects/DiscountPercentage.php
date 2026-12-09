<?php

declare(strict_types=1);

namespace Catalog\Product\Domain\ValueObjects;

use Catalog\Product\Domain\Exceptions\InvalidDiscountPercentageException;
use Catalog\Shared\Domain\ValueObjects\IntegerValueObject;

final readonly class DiscountPercentage extends IntegerValueObject
{
    public const MIN_PERCENTAGE = 1;
    public const MAX_PERCENTAGE = 100;

    public function __construct(int $percentage)
    {
        parent::__construct($percentage);
        $this->validatePercentage($percentage);
    }

    public function __toString(): string
    {
        return $this->value() . "%";
    }

    private function validatePercentage(int $percentage): void
    {
        if ($percentage < self::MIN_PERCENTAGE || $percentage > self::MAX_PERCENTAGE) {
            throw new InvalidDiscountPercentageException(
                sprintf(
                    "Invalid percentage (%s), must be between %d and %d.",
                    $percentage,
                    self::MIN_PERCENTAGE,
                    self::MAX_PERCENTAGE
                )
            );
        }
    }
}
