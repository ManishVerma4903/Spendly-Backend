<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseSplitResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'participant_name' => $this->participant_name,
            'amount_owed' => $this->amount_owed,
            'amount_paid' => $this->amount_paid,
            'status' => $this->status,
            'transactions' => TransactionResource::collection($this->whenLoaded('transactions')),
        ];
    }
}
