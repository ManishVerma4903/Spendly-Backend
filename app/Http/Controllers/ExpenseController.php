<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Http\Requests\UpdateExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    protected $expenseService;

    public function __construct(ExpenseService $expenseService)
    {
        $this->expenseService = $expenseService;
    }

    public function categories(): JsonResponse
    {
        $categories = $this->expenseService->getCategories();
        return $this->sendResponse($categories);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Expense::where('user_id', $request->user()->id)
            ->with(['splits']);

        // Filtering
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('start_date') || $request->has('date_from')) {
            $from = $request->start_date ?? $request->date_from;
            $query->where('expense_date', '>=', $from);
        }

        if ($request->has('end_date') || $request->has('date_to')) {
            $to = $request->end_date ?? $request->date_to;
            $query->where('expense_date', '<=', $to);
        }

        if ($request->has('transaction_type')) {
            $query->where('transaction_type', $request->transaction_type);
        }

        $expenses = $query->orderByDesc('expense_date')
            ->orderByDesc('created_at')
            ->paginate($request->get('per_page', 15));

        return $this->sendResponse(ExpenseResource::collection($expenses->items()));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->all();

        // Credit transactions cannot be group expenses
        if (($data['transaction_type'] ?? 'debit') === 'credit' && ($data['type'] ?? '') === 'group') {
            return response()->json([
                'success' => false,
                'message' => 'Group expenses are not allowed for credit transactions.',
            ], 422);
        }

        // Check if the user has any bank accounts
        if (!$data['bank_account_id']) {
            return $this->sendError('Please add a bank account before recording expenses.', 400);
        }

        $expense = $this->expenseService->createExpense($request->validated(), $user);
        
        return $this->sendResponse(new ExpenseResource($expense->load('splits')), 'Expense created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Expense $expense): JsonResponse
    {
        $this->authorize('view', $expense);
        
        return $this->sendResponse(new ExpenseResource($expense->load(['splits.transactions'])));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateExpenseRequest $request, Expense $expense): JsonResponse
    {
        $this->authorize('update', $expense);
        
        $updatedExpense = $this->expenseService->updateExpense($expense, $request->validated());
        
        return $this->sendResponse(new ExpenseResource($updatedExpense->load('splits')), 'Expense updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Expense $expense): JsonResponse
    {
        $this->authorize('delete', $expense);
        
        $expense->delete();

        return $this->sendResponse([], 'Expense deleted successfully.');
    }
}
