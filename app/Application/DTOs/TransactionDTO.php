<?php

namespace App\Application\DTOs;

final class TransactionDTO
{
    public function __construct(
        public int $id,
        public string $type,
        public int $amount,
        public string $amountFormatted,
        public int $walletId,
        public ?int $relatedWalletId,
        public string $createdAt
    ) {
    }
}



