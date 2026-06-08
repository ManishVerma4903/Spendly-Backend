<?php

namespace App\Http\Resources;

use App\Enums\ExpenseType;
use Illuminate\Http\Resources\Json\JsonResource;

class ExpenseResource extends JsonResource
{
    public function toArray($request): array
    {
        $splitsCount = $this->splits->count();
        
        if ($splitsCount > 0) {
            $totalLent = $this->splits->sum('amount_owed');
        } else {
            // If no splits are saved yet, calculate potential lent amount based on total and user share
            $totalLent = $this->type === ExpenseType::GROUP ? ($this->total_amount - $this->user_share) : 0;
        }

        $totalReceived = $this->splits->sum('amount_paid');
        $netBalance = $totalLent - $totalReceived;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'total_amount' => $this->total_amount,
            'user_share' => $this->user_share,
            'type' => $this->type,
            'transaction_type' => $this->transaction_type,
            'total_persons' => $this->total_persons,
            'category' => $this->category,
            'payment_method' => $this->payment_method,
            'expense_date' => $this->expense_date->toDateString(),
            'total_lent' => number_format($totalLent, 2, '.', ''),
            'total_received' => number_format($totalReceived, 2, '.', ''),
            'net_balance' => number_format($netBalance, 2, '.', ''),
            'splits' => ExpenseSplitResource::collection($this->whenLoaded('splits')),
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
