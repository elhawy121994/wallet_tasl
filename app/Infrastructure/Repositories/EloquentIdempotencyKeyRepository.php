<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\IdempotencyKeyRepositoryInterface;
use App\Domain\ValueObjects\IdempotencyKey;
use App\Infrastructure\Models\IdempotencyKey as IdempotencyKeyModel;

final class EloquentIdempotencyKeyRepository implements IdempotencyKeyRepositoryInterface
{
    public function findByKey(IdempotencyKey $key): ?array
    {
        $model = IdempotencyKeyModel::where('key', $key->value)->first();

        if (!$model) {
            return null;
        }

        return [
            'id' => $model->id,
            'key' => $model->key,
            'wallet_id' => $model->wallet_id,
            'amount' => $model->amount,
            'type' => $model->type,
            'processed_at' => $model->processed_at,
            'created_at' => $model->created_at,
        ];
    }

    public function save(array $data): int
    {
        $model = IdempotencyKeyModel::where('key', $data['key'])->first();
        
        if (!$model) {
            $model = new IdempotencyKeyModel();
            $model->key = $data['key'];
            $model->created_at = $data['created_at'] ?? now();
        }

        $model->wallet_id = $data['wallet_id'] ?? $model->wallet_id;
        $model->amount = $data['amount'];
        $model->type = $data['type'];
        
        if (isset($data['processed_at'])) {
            $model->processed_at = $data['processed_at'];
        }
        
        $model->save();

        return $model->id;
    }
}

