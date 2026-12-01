<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain\ValueObjects;

use Catalog\Shared\Domain\ValueObjects\Currency;

use App\Tests\Shared\TestInfrastructure\CatalogTest;

class CurrencyTest extends CatalogTest
{
    public function testCurrencyShouldBeCreated(): void
    {
        $currency = Currency::Eur;

        $this->assertInstanceOf(Currency::class, $currency);
        $this->assertSame('EUR', $currency->value);
        $this->assertSame(Currency::Eur, Currency::tryFrom('EUR'));
    }

    public function testCurrencyWithoutValueShouldNotBeCreated(): void
    {
        $this->assertUnsupportedCurrency('');
    }

    public function testCurrencyWithNotValidCurrencyShouldNotBeCreated(): void
    {
        $this->assertUnsupportedCurrency('USD');
    }

    public function testCurrencyWithUnsupportedExternalValueShouldNotBeCreated(): void
    {
        $unsupportedCurrency = $this->faker->word() . '-unsupported';

        self::assertNull(Currency::tryFrom($unsupportedCurrency));
    }

    private function assertUnsupportedCurrency(string $currency): void
    {
        self::assertNull(Currency::tryFrom($currency));
    }
}
