<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBudgetRequest;
use App\Models\Budget;
use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BudgetController extends Controller
{
    protected $expenseService;

    public function __construct(ExpenseService $expenseService)
    {
        $this->expenseService = $expenseService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $month = $request->get('month', now()->month);
        $year = $request->get('year', now()->year);

        $budgets = Budget::where('user_id', $user->id)
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        // Calculate spent amount for each budget
        $budgets = $budgets->map(function ($budget) use ($user) {
            $spent = Expense::where('user_id', $user->id)
                ->where('category', $budget->category)
                ->where('transaction_type', 'debit')
                ->whereYear('expense_date', $budget->year)
                ->whereMonth('expense_date', $budget->month)
                ->sum('total_amount');

            $budget->spent = (float) $spent;
            $budget->remaining = (float) ($budget->limit - $spent);
            return $budget;
        });

        return $this->sendResponse($budgets);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreBudgetRequest $request): JsonResponse
    {
        $validated = $request->validated();
        
        $validated['user_id'] = $request->user()->id;
        $validated['month'] = $validated['month'] ?? now()->month;
        $validated['year'] = $validated['year'] ?? now()->year;

        $budget = Budget::create($validated);

        return $this->sendResponse($budget, 'Budget created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Budget $budget): JsonResponse
    {
        $this->authorize('view', $budget);
        
        $spent = Expense::where('user_id', $budget->user_id)
            ->where('category', $budget->category)
            ->where('transaction_type', 'debit')
            ->whereYear('expense_date', $budget->year)
            ->whereMonth('expense_date', $budget->month)
            ->sum('total_amount');

        $budget->spent = (float) $spent;
        $budget->remaining = (float) ($budget->limit - $spent);

        return $this->sendResponse($budget);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Budget $budget): JsonResponse
    {
        $this->authorize('update', $budget);

        $validated = $request->validate([
            'limit' => 'required|numeric|min:0',
        ]);

        $budget->update($validated);

        return $this->sendResponse($budget, 'Budget updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Budget $budget): JsonResponse
    {
        $this->authorize('delete', $budget);
        
        $budget->delete();

        return $this->sendResponse([], 'Budget deleted successfully.');
    }
}
