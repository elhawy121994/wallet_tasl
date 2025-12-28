<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount' => $this->amount,
            'amount_formatted' => $this->amountFormatted,
            'wallet_id' => $this->walletId,
            'related_wallet_id' => $this->relatedWalletId,
            'created_at' => $this->createdAt,
        ];
    }
}



