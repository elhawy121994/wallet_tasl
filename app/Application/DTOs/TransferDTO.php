<?php

namespace App\Application\DTOs;

final class TransferDTO
{
    public function __construct(
        public TransactionDTO $debitTransaction,
        public TransactionDTO $creditTransaction
    ) {
    }
}



