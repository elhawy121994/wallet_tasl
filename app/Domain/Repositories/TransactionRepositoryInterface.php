<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Transaction;

interface TransactionRepositoryInterface
{
    public function save(Transaction $transaction): Transaction;

    /**
     * @return Transaction[]
     */
    public function findByWallet(int $walletId, array $filters = []): array;

    public function findByIdempotencyKey(int $idempotencyKeyId): ?Transaction;
}



