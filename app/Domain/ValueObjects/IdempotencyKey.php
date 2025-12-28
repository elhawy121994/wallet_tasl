<?php

namespace App\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class IdempotencyKey
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    public function __construct(
        public string $value
    ) {
        if (!preg_match(self::UUID_PATTERN, $this->value)) {
            throw new InvalidArgumentException(
                'Idempotency key must be a valid UUID'
            );
        }
    }
}



