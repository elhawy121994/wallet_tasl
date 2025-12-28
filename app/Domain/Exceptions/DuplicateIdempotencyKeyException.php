<?php

namespace App\Domain\Exceptions;

use Exception;

final class DuplicateIdempotencyKeyException extends Exception
{
    public function __construct(string $message = 'Duplicate idempotency key')
    {
        parent::__construct($message);
    }
}



