<?php

namespace App\Domain\ValueObjects;

use App\Domain\Exceptions\InvalidAmountException;

final readonly class Money
{
    public function __construct(
        public int $amount
    ) {
        if ($this->amount < 0) {
            throw new InvalidAmountException('Amount must be a non-negative integer');
        }
    }

    public function equals(Money $other): bool
    {
        return $this->amount === $other->amount;
    }

    public function isGreaterThan(Money $other): bool
    {
        return $this->amount > $other->amount;
    }

    public function add(Money $other): Money
    {
        return new Money($this->amount + $other->amount);
    }

    public function subtract(Money $other): Money
    {
        $result = $this->amount - $other->amount;
        if ($result < 0) {
            throw new InvalidAmountException('Resulting amount cannot be negative');
        }
        return new Money($result);
    }
}



