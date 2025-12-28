<?php

namespace App\Application\Services;

use Illuminate\Support\Facades\DB;

final class DatabaseTransactionManager
{
    public function transaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}



