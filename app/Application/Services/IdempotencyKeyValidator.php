<?php

namespace App\Application\Services;

use App\Domain\ValueObjects\IdempotencyKey;
use InvalidArgumentException;

final class IdempotencyKeyValidator
{
    public function validate(string $idempotencyKeyValue): IdempotencyKey
    {
        if (empty($idempotencyKeyValue)) {
            throw new InvalidArgumentException('Idempotency-Key header is required');
        }

        try {
            return new IdempotencyKey($idempotencyKeyValue);
        } catch (InvalidArgumentException $e) {
            throw new InvalidArgumentException('Invalid idempotency key format. Must be a valid UUID');
        }
    }
}

