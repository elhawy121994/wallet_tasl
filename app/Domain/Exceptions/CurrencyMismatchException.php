<?php

namespace App\Domain\Exceptions;

use Exception;

final class CurrencyMismatchException extends Exception
{
    public function __construct(string $message = 'Currency mismatch between wallets')
    {
        parent::__construct($message);
    }
}



