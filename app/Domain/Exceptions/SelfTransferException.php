<?php

namespace App\Domain\Exceptions;

use Exception;

final class SelfTransferException extends Exception
{
    public function __construct(string $message = 'Self-transfer is not allowed')
    {
        parent::__construct($message);
    }
}



