<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WalletResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_name' => $this->ownerName,
            'currency' => $this->currency,
            'balance' => $this->balance,
            'balance_formatted' => $this->balanceFormatted,
        ];
    }
}



