<?php

namespace Tests\Unit\Domain\ValueObjects;

use App\Domain\ValueObjects\Currency;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function test_creates_currency_with_valid_iso_code(): void
    {
        $currency = new Currency('SAR');
        $this->assertEquals('SAR', $currency->code);
    }

    public function test_creates_currency_with_uppercase_code(): void
    {
        $currency = new Currency('USD');
        $this->assertEquals('USD', $currency->code);
    }

    public function test_rejects_invalid_format_short_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Currency('SA');
    }

    public function test_rejects_invalid_format_long_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Currency('SARX');
    }

    public function test_rejects_lowercase_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Currency('sar');
    }

    public function test_rejects_numeric_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Currency('123');
    }

    public function test_equals_compares_codes(): void
    {
        $currency1 = new Currency('SAR');
        $currency2 = new Currency('SAR');
        $currency3 = new Currency('USD');

        $this->assertTrue($currency1->equals($currency2));
        $this->assertFalse($currency1->equals($currency3));
    }

    public function test_sar_static_method(): void
    {
        $currency = Currency::sar();
        $this->assertEquals('SAR', $currency->code);
    }
}



