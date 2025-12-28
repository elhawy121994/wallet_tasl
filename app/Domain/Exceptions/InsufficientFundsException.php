<?php

namespace App\Domain\Exceptions;

use Exception;

final class InsufficientFundsException extends Exception
{
    public function __construct(string $message = 'Insufficient funds')
    {
        parent::__construct($message);
    }
}



