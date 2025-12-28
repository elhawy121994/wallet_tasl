<?php

namespace App\Domain\Exceptions;

use Exception;

final class InvalidAmountException extends Exception
{
    public function __construct(string $message = 'Invalid amount')
    {
        parent::__construct($message);
    }
}



