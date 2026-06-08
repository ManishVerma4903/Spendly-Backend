<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecordTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\ExpenseSplit;
use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    protected $expenseService;

    public function __construct(ExpenseService $expenseService)
    {
        $this->expenseService = $expenseService;
    }

    /**
     * Record a repayment from a participant.
     */
    public function store(RecordTransactionRequest $request): JsonResponse
    {
        $split = ExpenseSplit::findOrFail($request->expense_split_id);
        
        // Ensure the user owns the expense the split belongs to
        if ($split->expense->user_id !== $request->user()->id) {
            return $this->sendError('Unauthorized action.', 403);
        }

        $transaction = $this->expenseService->recordRepayment(
            $split, 
            (float) $request->amount,
            $request->bank_account_id
        );
        
        return $this->sendResponse(new TransactionResource($transaction), 'Repayment recorded successfully.');
    }
}
