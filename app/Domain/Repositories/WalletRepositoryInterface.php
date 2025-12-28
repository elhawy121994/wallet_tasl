<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Wallet;
use App\Domain\ValueObjects\Currency;

interface WalletRepositoryInterface
{
    public function find(int $id): ?Wallet;

    public function save(Wallet $wallet): Wallet;

    public function findByOwnerAndCurrency(string $ownerName, Currency $currency): ?Wallet;

    /**
     * @return Wallet[]
     */
    public function findAll(array $filters = []): array;

    /**
     * Get total count for pagination
     */
    public function count(array $filters = []): int;
}



