<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Entities\Wallet;
use App\Domain\Repositories\WalletRepositoryInterface;
use App\Domain\ValueObjects\Currency;
use App\Domain\ValueObjects\Money;
use App\Infrastructure\Models\Wallet as WalletModel;

final class EloquentWalletRepository implements WalletRepositoryInterface
{
    public function find(int $id): ?Wallet
    {
        $model = WalletModel::find($id);
        
        if (!$model) {
            return null;
        }

        return $this->toEntity($model);
    }

    public function save(Wallet $wallet): Wallet
    {
        $model = $wallet->id 
            ? WalletModel::findOrFail($wallet->id)
            : new WalletModel();

        $model->owner_name = $wallet->ownerName;
        $model->currency = $wallet->currency->code;
        $model->balance = $wallet->balance->amount;
        $model->save();

        return $this->toEntity($model);
    }

    public function findByOwnerAndCurrency(string $ownerName, Currency $currency): ?Wallet
    {
        $model = WalletModel::where('owner_name', $ownerName)
            ->where('currency', $currency->code)
            ->first();

        if (!$model) {
            return null;
        }

        return $this->toEntity($model);
    }

    /**
     * @return Wallet[]
     */
    public function findAll(array $filters = []): array
    {
        $query = WalletModel::query();

        if (isset($filters['owner_name'])) {
            $query->where('owner_name', $filters['owner_name']);
        }

        if (isset($filters['currency'])) {
            $query->where('currency', $filters['currency']);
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

    /**
     * Get total count for pagination
     */
    public function count(array $filters = []): int
    {
        $query = WalletModel::query();

        if (isset($filters['owner_name'])) {
            $query->where('owner_name', $filters['owner_name']);
        }

        if (isset($filters['currency'])) {
            $query->where('currency', $filters['currency']);
        }

        return $query->count();
    }

    private function toEntity(WalletModel $model): Wallet
    {
        return new Wallet(
            id: $model->id,
            ownerName: $model->owner_name,
            currency: new Currency($model->currency),
            balance: new Money($model->balance)
        );
    }
}



