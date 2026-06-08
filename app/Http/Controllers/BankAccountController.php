<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBankAccountRequest;
use App\Models\BankAccount;
use App\Models\Bank;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    /**
     * Display a listing of the user's banks.
     */
    public function index(Request $request): JsonResponse
    {
        $query = BankAccount::where('user_id', $request->user()->id);

        if ($request->boolean('include_archived', false)) {
            $query->withTrashed();
        } else {
            $query->where('is_active', true);
        }

        $accounts = $query->with('bank')->get();

        $enrichedAccounts = $accounts->map(function ($account) {
            return [
                'id' => $account->id,
                'bank_id' => $account->bank_id,
                'account_name' => $account->account_name,
                'account_number' => $account->account_number,
                'balance' => (float) $account->balance,
                'account_type' => $account->account_type,
                'is_active' => (bool) $account->is_active,
                'bank_name' => $account->bank ? $account->bank->name : 'Unknown Bank',
                'logo' => $account->bank ? $account->bank->logo : null,
                'is_archived' => !$account->is_active || $account->trashed(),
            ];
        });
        
        return $this->sendResponse($enrichedAccounts);
    }

    /**
     * Link a bank to the user.
     */
    public function store(StoreBankAccountRequest $request): JsonResponse
    {
        $user = $request->user();
        $bankId = (int) $request->bank_id;
        $accountType = ucfirst(strtolower($request->account_type ?? 'Secondary'));

        // Check if user is attempting to set/restore a Primary account and already has one active
        if ($accountType === 'Primary') {
            $hasPrimary = BankAccount::where('user_id', $user->id)
                ->where('is_active', true)
                ->where('account_type', 'Primary')
                ->exists();

            if ($hasPrimary) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only have one active primary account.'
                ], 422);
            }
        }

        // 1. Restrict duplicate active bank account creation
        $existingActive = BankAccount::where('user_id', $user->id)
            ->where('bank_id', $bankId)
            ->where('is_active', true)
            ->first();

        if ($existingActive) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active account linked with this bank.'
            ], 422);
        }

        // 2. Check for archived bank account to restore & recycle
        $existingArchived = BankAccount::where('user_id', $user->id)
            ->where('bank_id', $bankId)
            ->where('is_active', false)
            ->withTrashed()
            ->first();

        if ($existingArchived) {
            $existingArchived->restore();
            $existingArchived->is_active = true;
            $existingArchived->account_name = $request->account_name;
            $existingArchived->balance = (float) $request->balance;
            $existingArchived->account_type = $accountType;
            $existingArchived->save();

            return $this->sendResponse($existingArchived, 'Bank account restored and updated successfully.');
        }

        // 3. Create a new bank account
        $bankAccount = BankAccount::create([
            'user_id' => $user->id,
            'bank_id' => $bankId,
            'account_name' => $request->account_name,
            'balance' => (float) $request->balance,
            'account_type' => $accountType,
            'is_active' => true,
        ]);

        return $this->sendResponse($bankAccount, 'Bank linked successfully.');
    }

    /**
     * Update a linked bank's details.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $request->validate([
            'account_name' => ['nullable', 'string', 'max:255'],
            'balance' => ['nullable', 'numeric', 'min:0'],
            'account_type' => ['nullable', 'string', \Illuminate\Validation\Rule::in(['Primary', 'Secondary', 'Saving', 'primary', 'secondary', 'saving'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $bankAccount = BankAccount::where('user_id', $request->user()->id)
            ->withTrashed()
            ->where(function ($query) use ($id) {
                $query->where('id', $id)
                      ->orWhere('bank_id', $id);
            })
            ->orderByDesc('is_active')
            ->first();

        if (!$bankAccount) {
            return $this->sendError('Bank account not found.', 404);
        }

        $targetType = $request->has('account_type') 
            ? ucfirst(strtolower($request->account_type)) 
            : $bankAccount->account_type;

        $targetActive = $request->has('is_active') 
            ? (bool) $request->is_active 
            : $bankAccount->is_active;

        // Ensure user cannot have more than one active primary account
        if ($targetActive && $targetType === 'Primary') {
            $hasOtherPrimary = BankAccount::where('user_id', $request->user()->id)
                ->where('is_active', true)
                ->where('account_type', 'Primary')
                ->where('id', '!=', $bankAccount->id)
                ->exists();

            if ($hasOtherPrimary) {
                return response()->json([
                    'success' => false,
                    'message' => 'You can only have one active primary account.'
                ], 422);
            }
        }

        if ($request->has('account_name')) {
            $bankAccount->account_name = $request->account_name;
        }
        if ($request->has('balance')) {
            $bankAccount->balance = (float) $request->balance;
        }
        if ($request->has('account_type')) {
            $bankAccount->account_type = $targetType;
        }
        if ($request->has('is_active')) {
            $isActive = (bool) $request->is_active;
            $bankAccount->is_active = $isActive;
            if ($isActive) {
                $bankAccount->restore();
            } else {
                $bankAccount->delete();
            }
        }

        $bankAccount->save();

        return $this->sendResponse($bankAccount, 'Bank account updated successfully.');
    }

    /**
     * Archive a linked bank account.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();

        // Find the account including soft deleted ones by id or bank_id, prioritizing active ones
        $account = BankAccount::where('user_id', $user->id)
            ->withTrashed()
            ->where(function ($query) use ($id) {
                $query->where('id', $id)
                      ->orWhere('bank_id', $id);
            })
            ->orderByDesc('is_active')
            ->first();

        if (!$account) {
            return $this->sendError('Bank account not found.', 404);
        }

        // STEP 1: Check active account count for authenticated user
        $activeCount = BankAccount::where('user_id', $user->id)
            ->where('is_active', true)
            ->count();

        // STEP 2: If active account count <= 1 and the account we are deleting is currently active:
        if ($account->is_active && $activeCount <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete the last active bank account. You must have at least one active bank account.'
            ], 422);
        }

        // STEP 3: Archive by setting is_active = false and soft deleting the record
        $account->is_active = false;
        $account->save();
        $account->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bank account archived successfully'
        ]);
    }

    /**
     * Transfer money between two user bank accounts.
     */
    public function transfer(Request $request): JsonResponse
    {
        $request->validate([
            'from_account_id' => ['required', 'integer'],
            'to_account_id' => ['required', 'integer', 'different:from_account_id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'date' => ['nullable', 'date'],
        ]);

        $user = $request->user();
        $amount = (float) $request->amount;
        $date = $request->date ?? now()->toDateString();
        $description = $request->description;

        // Fetch source and destination accounts by id or bank_id
        $fromAccount = BankAccount::where('user_id', $user->id)
            ->where('is_active', true)
            ->where(function ($query) use ($request) {
                $query->where('id', $request->from_account_id)
                      ->orWhere('bank_id', $request->from_account_id);
            })
            ->first();

        if (!$fromAccount) {
            return response()->json([
                'success' => false,
                'message' => 'The selected from account is invalid or archived.'
            ], 422);
        }

        $toAccount = BankAccount::where('user_id', $user->id)
            ->where('is_active', true)
            ->where(function ($query) use ($request) {
                $query->where('id', $request->to_account_id)
                      ->orWhere('bank_id', $request->to_account_id);
            })
            ->first();

        if (!$toAccount) {
            return response()->json([
                'success' => false,
                'message' => 'The selected to account is invalid or archived.'
            ], 422);
        }

        // Check for sufficient balance
        if ($fromAccount->balance < $amount) {
            return response()->json([
                'success' => false,
                'message' => 'Insufficient balance in the source account.'
            ], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($fromAccount, $toAccount, $amount, $date, $description, $user) {
            // 1. Decrement source balance
            $fromAccount->decrement('balance', $amount);

            // 2. Increment destination balance
            $toAccount->increment('balance', $amount);

            // 3. Create debit expense transaction (Transfer Out)
            \App\Models\Expense::create([
                'user_id' => $user->id,
                'title' => 'Transfer to ' . $toAccount->account_name,
                'description' => $description ?? 'Self account transfer',
                'total_amount' => $amount,
                'user_share' => $amount,
                'type' => \App\Enums\ExpenseType::PERSONAL,
                'transaction_type' => 'debit',
                'bank_id' => $fromAccount->bank_id,
                'bank_account_id' => $fromAccount->id,
                'category' => 'Transfer',
                'payment_method' => 'Account Transfer',
                'expense_date' => $date,
            ]);

            // 4. Create credit expense transaction (Transfer In)
            \App\Models\Expense::create([
                'user_id' => $user->id,
                'title' => 'Transfer from ' . $fromAccount->account_name,
                'description' => $description ?? 'Self account transfer',
                'total_amount' => $amount,
                'user_share' => $amount,
                'type' => \App\Enums\ExpenseType::PERSONAL,
                'transaction_type' => 'credit',
                'bank_id' => $toAccount->bank_id,
                'bank_account_id' => $toAccount->id,
                'category' => 'Transfer',
                'payment_method' => 'Account Transfer',
                'expense_date' => $date,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Transfer completed successfully.',
            'from_account' => [
                'id' => $fromAccount->id,
                'account_name' => $fromAccount->account_name,
                'balance' => (float) $fromAccount->fresh()->balance,
            ],
            'to_account' => [
                'id' => $toAccount->id,
                'account_name' => $toAccount->account_name,
                'balance' => (float) $toAccount->fresh()->balance,
            ]
        ]);
    }

    /**
     * Get summary statistics for accounts.
     */
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();
        $startOfPrevMonth = now()->subMonth()->startOfMonth()->toDateString();
        $endOfPrevMonth = now()->subMonth()->endOfMonth()->toDateString();

        // 1. Total Balance of active accounts
        $totalBalance = (float) BankAccount::where('user_id', $user->id)
            ->where('is_active', true)
            ->sum('balance');

        // 2. Total Credit for the current month
        $totalCredit = (float) \App\Models\Expense::where('user_id', $user->id)
            ->where('transaction_type', 'credit')
            ->whereBetween('expense_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        // 3. Total Debit for the current month
        $totalDebit = (float) \App\Models\Expense::where('user_id', $user->id)
            ->where('transaction_type', 'debit')
            ->whereBetween('expense_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        // 4. Total Saving Balance (active bank accounts where type is saving)
        $totalSavingBalance = (float) BankAccount::where('user_id', $user->id)
            ->where('is_active', true)
            ->whereIn('account_type', ['Saving', 'saving'])
            ->sum('balance');

        // --- TREND CALCULATIONS ---
        
        // Helper to calculate percentage trend
        $calcTrend = function ($current, $previous) {
            if ($previous == 0) {
                if ($current > 0) {
                    return '+100.0%';
                } elseif ($current < 0) {
                    return '-100.0%';
                } else {
                    return '+0.0%';
                }
            }
            $diff = $current - $previous;
            $percent = ($diff / abs($previous)) * 100;
            $prefix = $percent >= 0 ? '+' : '';
            return $prefix . number_format($percent, 1) . '%';
        };

        // A. Net Worth Trend
        $previousNetWorth = $totalBalance - $totalCredit + $totalDebit;
        $activeNetworthTrend = $totalBalance >= $previousNetWorth ? 'up' : 'down';
        $activeNetworthTrendString = $calcTrend($totalBalance, $previousNetWorth);

        // B. Credit Trend
        $prevMonthCredit = (float) \App\Models\Expense::where('user_id', $user->id)
            ->where('transaction_type', 'credit')
            ->whereBetween('expense_date', [$startOfPrevMonth, $endOfPrevMonth])
            ->sum('total_amount');
        
        $creditTrend = $calcTrend($totalCredit, $prevMonthCredit);

        // C. Debit Trend
        $prevMonthDebit = (float) \App\Models\Expense::where('user_id', $user->id)
            ->where('transaction_type', 'debit')
            ->whereBetween('expense_date', [$startOfPrevMonth, $endOfPrevMonth])
            ->sum('total_amount');
        
        $debitTrend = $calcTrend($totalDebit, $prevMonthDebit);

        // D. Saving Trend
        $savingAccountIds = BankAccount::where('user_id', $user->id)
            ->where('is_active', true)
            ->whereIn('account_type', ['Saving', 'saving'])
            ->pluck('id');

        $currentSavingCredits = (float) \App\Models\Expense::where('user_id', $user->id)
            ->whereIn('bank_account_id', $savingAccountIds)
            ->where('transaction_type', 'credit')
            ->whereBetween('expense_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        $currentSavingDebits = (float) \App\Models\Expense::where('user_id', $user->id)
            ->whereIn('bank_account_id', $savingAccountIds)
            ->where('transaction_type', 'debit')
            ->whereBetween('expense_date', [$startOfMonth, $endOfMonth])
            ->sum('total_amount');

        $prevSavingBalance = $totalSavingBalance - $currentSavingCredits + $currentSavingDebits;

        $savingTrend = $calcTrend($totalSavingBalance, $prevSavingBalance);

        return $this->sendResponse([
            [
                'label' => 'Total Balance', 
                'value' => $totalBalance, 
                'trend' => $activeNetworthTrendString,
                'activeNetworth' => $activeNetworthTrend,
                'type' => 'funds'
            ],
            [
                'label' => 'Total Credit', 
                'value' => $totalCredit, 
                'trend' => $creditTrend,
                'type' => 'credit'
            ],
            [
                'label' => 'Total Debit', 
                'value' => $totalDebit, 
                'trend' => $debitTrend,
                'type' => 'debt'
            ],
            [
                'label' => 'Total Saving', 
                'value' => $totalSavingBalance, 
                'trend' => $savingTrend,
                'type' => 'savings'
            ],
        ]);
    }
}
