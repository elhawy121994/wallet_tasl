<?php

namespace App\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'key',
        'wallet_id',
        'amount',
        'type',
        'processed_at',
        'created_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'processed_at' => 'datetime',
        'created_at' => 'datetime',
    ];
}



