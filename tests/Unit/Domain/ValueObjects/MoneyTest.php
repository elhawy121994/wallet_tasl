<?php

namespace Tests\Unit\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidAmountException;
use App\Domain\ValueObjects\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function test_creates_money_with_positive_integer(): void
    {
        $money = new Money(100);
        $this->assertEquals(100, $money->amount);
    }

    public function test_accepts_zero_amount(): void
    {
        $money = new Money(0);
        $this->assertEquals(0, $money->amount);
    }

    public function test_rejects_negative_amount(): void
    {
        $this->expectException(InvalidAmountException::class);
        new Money(-100);
    }

    public function test_equals_compares_amounts(): void
    {
        $money1 = new Money(100);
        $money2 = new Money(100);
        $money3 = new Money(200);

        $this->assertTrue($money1->equals($money2));
        $this->assertFalse($money1->equals($money3));
    }

    public function test_is_greater_than(): void
    {
        $money1 = new Money(200);
        $money2 = new Money(100);

        $this->assertTrue($money1->isGreaterThan($money2));
        $this->assertFalse($money2->isGreaterThan($money1));
    }

    public function test_add_returns_new_money(): void
    {
        $money1 = new Money(100);
        $money2 = new Money(50);
        $result = $money1->add($money2);

        $this->assertEquals(150, $result->amount);
        $this->assertNotSame($money1, $result);
    }

    public function test_subtract_returns_new_money(): void
    {
        $money1 = new Money(100);
        $money2 = new Money(50);
        $result = $money1->subtract($money2);

        $this->assertEquals(50, $result->amount);
    }

    public function test_subtract_allows_zero_result(): void
    {
        $money1 = new Money(100);
        $money2 = new Money(100);

        $result = $money1->subtract($money2);
        $this->assertEquals(0, $result->amount);
    }

    public function test_subtract_throws_exception_when_result_is_negative(): void
    {
        $money1 = new Money(50);
        $money2 = new Money(100);

        $this->expectException(InvalidAmountException::class);
        $money1->subtract($money2);
    }
}



