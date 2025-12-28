<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Transaction;
use App\Domain\Repositories\TransactionRepositoryInterface;
use App\Domain\ValueObjects\Money;
use App\Infrastructure\Models\Transaction as TransactionModel;

final class EloquentTransactionRepository implements TransactionRepositoryInterface
{
    public function save(Transaction $transaction): Transaction
    {
        $model = $transaction->id 
            ? TransactionModel::findOrFail($transaction->id)
            : new TransactionModel();

        $model->type = $transaction->type;
        $model->wallet_id = $transaction->walletId;
        $model->related_wallet_id = $transaction->relatedWalletId;
        $model->amount = $transaction->amount->amount;
        $model->debit_credit = $transaction->debitCredit;
        $model->idempotency_key_id = $transaction->idempotencyKeyId;
        // Convert DateTimeImmutable to Carbon for Eloquent
        $model->created_at = $transaction->createdAt instanceof \DateTimeImmutable
            ? \Carbon\Carbon::instance($transaction->createdAt)
            : $transaction->createdAt;
        $model->save();

        return $this->toEntity($model);
    }

    /**
     * @return Transaction[]
     */
    public function findByWallet(int $walletId, array $filters = []): array
    {
        $query = TransactionModel::where('wallet_id', $walletId);

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        $query->orderBy('created_at', 'desc');

        if (isset($filters['limit'])) {
            $query->limit($filters['limit']);
        }

        if (isset($filters['offset'])) {
            $query->offset($filters['offset']);
        }

        return $query->get()->map(fn($model) => $this->toEntity($model))->toArray();
    }

    public function findByIdempotencyKey(int $idempotencyKeyId): ?Transaction
    {
        $model = TransactionModel::where('idempotency_key_id', $idempotencyKeyId)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$model) {
            return null;
        }

        return $this->toEntity($model);
    }

    private function toEntity(TransactionModel $model): Transaction
    {
        // Convert Carbon to DateTimeImmutable
        $createdAt = $model->created_at instanceof \DateTimeImmutable
            ? $model->created_at
            : \DateTimeImmutable::createFromMutable($model->created_at);

        return new Transaction(
            id: $model->id,
            type: $model->type,
            walletId: $model->wallet_id,
            relatedWalletId: $model->related_wallet_id,
            amount: new Money($model->amount),
            debitCredit: $model->debit_credit,
            idempotencyKeyId: $model->idempotency_key_id,
            createdAt: $createdAt
        );
    }
}



