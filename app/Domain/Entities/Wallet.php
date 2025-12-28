<?php

namespace App\Domain\Entities;

use App\Domain\ValueObjects\Currency;
use App\Domain\ValueObjects\Money;

final class Wallet
{
    public function __construct(
        public ?int $id,
        public string $ownerName, // Required, must be valid username (English)
        public Currency $currency,
        public Money $balance
    ) {
    }

    public function hasSufficientBalance(Money $amount): bool
    {
        return $this->balance->isGreaterThan($amount) || $this->balance->equals($amount);
    }

    public function deposit(Money $amount): void
    {
        $this->balance = $this->balance->add($amount);
    }

    public function withdraw(Money $amount): void
    {
        if (!$this->hasSufficientBalance($amount)) {
            throw new \App\Domain\Exceptions\InsufficientFundsException();
        }
        $this->balance = $this->balance->subtract($amount);
    }
}



