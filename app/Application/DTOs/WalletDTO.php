<?php

namespace App\Application\DTOs;

final class WalletDTO
{
    public function __construct(
        public int $id,
        public string $ownerName, // Required, username (English)
        public string $currency,
        public int $balance,
        public string $balanceFormatted
    ) {
    }
}



