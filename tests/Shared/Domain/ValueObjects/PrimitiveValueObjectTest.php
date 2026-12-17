<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain\ValueObjects;

use App\Tests\Shared\TestInfrastructure\CatalogTest;
use Catalog\Shared\Domain\ValueObjects\IntegerValueObject;
use Catalog\Shared\Domain\ValueObjects\StringValueObject;

final class PrimitiveValueObjectTest extends CatalogTest
{
    public function testStringValueObjectReturnsItsValue(): void
    {
        $valueObject = new StringValueObjectTestValue('catalog');

        self::assertSame('catalog', $valueObject->value());
    }

    public function testIntegerValueObjectReturnsItsValue(): void
    {
        $valueObject = new IntegerValueObjectTestValue(42);

        self::assertSame(42, $valueObject->value());
    }
}

final readonly class StringValueObjectTestValue extends StringValueObject
{
}

final readonly class IntegerValueObjectTestValue extends IntegerValueObject
{
}
