<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BankAccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'account_name' => $this->account_name,
            'bank_id' => $this->bank_id,
            'bank' => $this->bank, // This will return the Bank model
            'account_number' => $this->account_number,
            'balance' => $this->balance,
            'account_type' => $this->account_type,
            'is_default' => $this->id === $request->user()->default_bank_account_id,
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
