<?php

namespace App\Domain\Repositories;

use App\Domain\ValueObjects\IdempotencyKey;

interface IdempotencyKeyRepositoryInterface
{
    public function findByKey(IdempotencyKey $key): ?array;

    public function save(array $data): int; // returns the id
}



