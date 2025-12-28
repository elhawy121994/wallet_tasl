<?php

namespace App\Domain\Entities;

use App\Domain\ValueObjects\Money;

final class Transaction
{
    public function __construct(
        public ?int $id,
        public string $type, // deposit, withdraw, transfer
        public int $walletId,
        public ?int $relatedWalletId,
        public Money $amount,
        public string $debitCredit, // debit or credit
        public int $idempotencyKeyId,
        public \DateTimeImmutable $createdAt
    ) {
    }
}



