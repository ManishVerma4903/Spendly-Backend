<?php

namespace App\Services;

use App\Enums\ExpenseType;
use App\Enums\SplitStatus;
use App\Enums\TransactionType;
use App\Models\Expense;
use App\Models\ExpenseSplit;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    /**
     * Create a new expense with optional splits.
     */
    public function createExpense(array $data, User $user): Expense
    {
        return DB::transaction(function () use ($data, $user) {
            $type = $data['type'];
            $totalAmount = $data['total_amount'];
            $participants = isset($data['participants']) ? $data['participants'] : [];
            $totalPersons = isset($data['total_persons']) ? (int) $data['total_persons'] : null;
            $userShare = isset($data['user_share']) ? $data['user_share'] : null;

            if ($type === ExpenseType::PERSONAL) {
                $userShare = $totalAmount;
                $participants = [];
                $totalPersons = null;
            } elseif ($type === ExpenseType::GROUP) {
                // If participants are NOT provided, but total_persons is, create generic ones
                if (empty($participants) && $totalPersons && $totalPersons >= 2) {
                    $splitAmount = round($totalAmount / $totalPersons, 2);
                    $userShare = $splitAmount;
                    
                    for ($i = 1; $i < $totalPersons; $i++) {
                        $participants[] = [
                            'name' => 'Friend ' . $i,
                            'amount' => $splitAmount
                        ];
                    }

                    // Handle rounding diff
                    $totalCalculated = $userShare + (($totalPersons - 1) * $splitAmount);
                    if ($totalCalculated != $totalAmount) {
                        $participants[count($participants) - 1]['amount'] += ($totalAmount - $totalCalculated);
                    }
                } elseif (!empty($participants)) {
                    $userShare = $userShare !== null ? $userShare : $totalAmount;
                    $splitsSum = collect($participants)->sum('amount');

                    if (abs(($splitsSum + $userShare) - $totalAmount) > 0.01) {
                        throw ValidationException::withMessages([
                            'total_amount' => 'Sum of participants amount and user share must equal total amount.',
                        ]);
                    }
                } else {
                    $userShare = $userShare !== null ? $userShare : $totalAmount;
                }
            }

            $transactionType = isset($data['transaction_type']) ? $data['transaction_type'] : 'debit';
            $bankId = isset($data['bank_account_id']) ? $data['bank_account_id'] : null;

            $actualBankAccountId = null;
            $actualBankId = null;

            // Update Bank Balance
            if ($bankId) {
                $bankAccount = \App\Models\BankAccount::where('user_id', $user->id)
                    ->where(function ($query) use ($bankId) {
                        $query->where('id', $bankId)
                              ->orWhere('bank_id', $bankId);
                    })
                    ->first();
                if (!$bankAccount) {
                    throw ValidationException::withMessages([
                        'bank_account_id' => 'The selected bank account is invalid.',
                    ]);
                }
                if (!$bankAccount->is_active) {
                    throw ValidationException::withMessages([
                        'bank_account_id' => 'This bank account is archived.',
                    ]);
                }

                $actualBankAccountId = $bankAccount->id;
                $actualBankId = $bankAccount->bank_id;

                if ($transactionType === 'credit') {
                    $bankAccount->increment('balance', $totalAmount);
                } else {
                    $bankAccount->decrement('balance', $totalAmount);
                }
            }

            $expense = Expense::create([
                'user_id' => $user->id,
                'bank_id' => $actualBankId,
                'bank_account_id' => $actualBankAccountId,
                'title' => isset($data['title']) ? $data['title'] : null,
                'description' => isset($data['description']) ? $data['description'] : null,
                'total_amount' => $totalAmount,
                'user_share' => $userShare,
                'type' => $type,
                'total_persons' => $totalPersons,
                'category' => $data['category'],
                'payment_method' => isset($data['payment_method']) ? $data['payment_method'] : null,
                'expense_date' => $data['expense_date'],
                'transaction_type' => $transactionType,
            ]);

            foreach ($participants as $participant) {
                $expense->splits()->create([
                    'participant_name' => $participant['name'],
                    'amount_owed' => $participant['amount'],
                    'amount_paid' => 0,
                    'status' => SplitStatus::PENDING,
                ]);
            }

            return $expense;
        });
    }

    /**
     * Update an existing expense.
     */
    public function updateExpense(Expense $expense, array $data): Expense
    {
        return DB::transaction(function () use ($expense, $data) {
            $type = isset($data['type']) ? $data['type'] : $expense->type;
            $totalAmount = isset($data['total_amount']) ? $data['total_amount'] : $expense->total_amount;
            $participants = isset($data['participants']) ? $data['participants'] : null;
            $totalPersons = isset($data['total_persons']) ? (int) $data['total_persons'] : $expense->total_persons;
            $userShare = isset($data['user_share']) ? $data['user_share'] : null;

            if ($type === ExpenseType::PERSONAL) {
                $userShare = $totalAmount;
                $participants = [];
                $totalPersons = null;
            } elseif ($type === ExpenseType::GROUP) {
                if ($participants === null && isset($data['total_persons'])) {
                    $totalPersons = (int) $data['total_persons'];
                    $splitAmount = round($totalAmount / $totalPersons, 2);
                    $userShare = $splitAmount;
                    $participants = [];
                    
                    for ($i = 1; $i < $totalPersons; $i++) {
                        $participants[] = [
                            'name' => 'Friend ' . $i,
                            'amount' => $splitAmount
                        ];
                    }

                    $totalCalculated = $userShare + (($totalPersons - 1) * $splitAmount);
                    if ($totalCalculated != $totalAmount) {
                        $participants[count($participants) - 1]['amount'] += ($totalAmount - $totalCalculated);
                    }
                } elseif ($participants !== null && !empty($participants)) {
                    $userShare = $userShare !== null ? $userShare : $expense->user_share;
                    $splitsSum = collect($participants)->sum('amount');

                    if (abs(($splitsSum + $userShare) - $totalAmount) > 0.01) {
                        throw ValidationException::withMessages([
                            'total_amount' => 'Sum of participants amount and user share must equal total amount.',
                        ]);
                    }
                } else {
                    $userShare = $userShare !== null ? $userShare : $expense->user_share;
                }
            }

            $expense->update([
                'title' => isset($data['title']) ? $data['title'] : $expense->title,
                'description' => isset($data['description']) ? $data['description'] : $expense->description,
                'total_amount' => $totalAmount,
                'user_share' => $userShare,
                'type' => $type,
                'total_persons' => $totalPersons,
                'category' => isset($data['category']) ? $data['category'] : $expense->category,
                'payment_method' => isset($data['payment_method']) ? $data['payment_method'] : $expense->payment_method,
                'expense_date' => isset($data['expense_date']) ? $data['expense_date'] : $expense->expense_date,
            ]);

            if ($participants !== null) {
                $expense->splits()->delete();
                foreach ($participants as $participant) {
                    $expense->splits()->create([
                        'participant_name' => $participant['name'],
                        'amount_owed' => $participant['amount'],
                        'amount_paid' => 0,
                        'status' => SplitStatus::PENDING,
                    ]);
                }
            }

            return $expense;
        });
    }

    /**
     * Record a repayment for a split.
     */
    public function recordRepayment(ExpenseSplit $split, float $amount, ?int $bankId = null): Transaction
    {
        return DB::transaction(function () use ($split, $amount, $bankId) {
            $user = $split->expense->user;
            $newPaidAmount = $split->amount_paid + $amount;

            if ($newPaidAmount > $split->amount_owed) {
                throw ValidationException::withMessages([
                    'amount' => 'Repayment amount exceeds the amount owed.',
                ]);
            }

            $split->amount_paid = $newPaidAmount;
            
            if ($newPaidAmount >= $split->amount_owed) {
                $split->status = SplitStatus::SETTLED;
            } elseif ($newPaidAmount > 0) {
                $split->status = SplitStatus::PARTIAL;
            }

            $split->save();

            // Update Bank Balance
            // Update Bank Balance
            if ($bankId) {
                $bankAccount = \App\Models\BankAccount::where('user_id', $user->id)
                    ->where(function ($query) use ($bankId) {
                        $query->where('id', $bankId)
                              ->orWhere('bank_id', $bankId);
                    })
                    ->first();
                if (!$bankAccount) {
                    throw ValidationException::withMessages([
                        'bank_account_id' => 'The selected bank account is invalid.',
                    ]);
                }
                if (!$bankAccount->is_active) {
                    throw ValidationException::withMessages([
                        'bank_account_id' => 'This bank account is archived.',
                    ]);
                }

                $bankAccount->increment('balance', $amount);
            }

            return $split->transactions()->create([
                'amount' => $amount,
                'type' => TransactionType::RECEIVED,
            ]);
        });
    }

    /**
     * Get daily income & expense totals for the current week (Mon–Sun).
     * Accepts optional Request to scope by start_date/end_date.
     */
    public function getWeeklyChartData(User $user, ?Request $request = null): array
    {
        $startOfWeek = now()->startOfWeek(1); // Monday
        $endOfWeek   = now()->endOfWeek(7);   // Sunday

        $query = Expense::where('user_id', $user->id);

        if ($request && $request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        } else {
            $query->whereBetween('expense_date', [$startOfWeek->toDateString(), $endOfWeek->toDateString()]);
        }

        $expenses = $query->get();

        $dayMap = [
            1 => 'Mon',
            2 => 'Tue',
            3 => 'Wed',
            4 => 'Thu',
            5 => 'Fri',
            6 => 'Sat',
            7 => 'Sun',
        ];

        // Initialize all days with 0
        $chart = [];
        foreach ($dayMap as $iso => $name) {
            $chart[$iso] = ['name' => $name, 'income' => 0.0, 'expense' => 0.0];
        }

        foreach ($expenses as $expense) {
            $iso = (int) $expense->expense_date->isoFormat('E'); // 1=Mon … 7=Sun
            if (!isset($chart[$iso])) {
                continue;
            }
            if ($expense->transaction_type === 'credit') {
                $chart[$iso]['income'] += (float) $expense->total_amount;
            } else {
                $chart[$iso]['expense'] += (float) $expense->total_amount;
            }
        }

        return array_values($chart);
    }

    public function getCategories(): array
    {
        return [
            'Food & Dining',
            'Groceries',
            'Travel',
            'Shopping',
            'Bills & Utilities',
            'Rent & Housing',
            'Entertainment',
            'Health & Medical',
            'Personal Care',
            'Group Expense',
            'Transfer',
            'Self Transfer',
            'Other',
        ];
    }

    /**
     * Get expense totals grouped by category.
     * Accepts optional Request to scope by start_date/end_date (defaults to current month).
     */
    public function getCategoryChartData(User $user, ?Request $request = null): array
    {
        $categories = $this->getCategories();

        // Initialize chart data with all categories set to 0
        $chartData = [];
        foreach ($categories as $cat) {
            $chartData[$cat] = ['name' => $cat, 'value' => 0.0];
        }

        $query = Expense::where('user_id', $user->id)
            ->where('transaction_type', 'debit');

        if ($request && $request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('expense_date', [$request->start_date, $request->end_date]);
        } else {
            $query->whereBetween('expense_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()]);
        }

        $expenses = $query->select('category', DB::raw('SUM(total_amount) as total'))
            ->groupBy('category')
            ->get();

        foreach ($expenses as $item) {
            if (isset($chartData[$item->category])) {
                $chartData[$item->category]['value'] = (float) $item->total;
            } else {
                $chartData['Other']['value'] += (float) $item->total;
            }
        }

        return array_values($chartData);
    }

    /**
     * Get user summary stats.
     * Accepts optional Request to scope by start_date/end_date (defaults to current month).
     */
    public function getUserSummary(User $user, ?Request $request = null): array
    {
        $hasDateRange = $request && $request->filled('start_date') && $request->filled('end_date');

        if ($hasDateRange) {
            $startDate = $request->start_date;
            $endDate = $request->end_date;
        } else {
            $startDate = now()->startOfMonth()->toDateString();
            $endDate = now()->endOfMonth()->toDateString();
        }

        // Expenses within the selected date range
        $rangeExpenses = Expense::where('user_id', $user->id)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->get();

        // Stats filtered by type
        $rangeDebits = $rangeExpenses->where('transaction_type', 'debit');

        $actualExpense = (float) $rangeDebits->sum('user_share');
        $totalLent = (float) $rangeDebits->sum(function ($expense) {
            return (float) ($expense->total_amount - $expense->user_share);
        });

        // 1. Current Balance: SUM(active accounts) — always current regardless of date range
        $totalBalance = (float) \App\Models\BankAccount::where('user_id', $user->id)
            ->where('is_active', true)
            ->sum('balance');

        // 2. Total Credit within date range
        $totalReceived = (float) $rangeExpenses->where('transaction_type', 'credit')->sum('total_amount');

        // 3. Total Debit within date range
        $totalExpense = (float) $rangeDebits->sum('total_amount');

        return [
            ['label' => 'Total Balance', 'value' => (float) $totalBalance],
            ['label' => 'Total Received', 'value' => (float) $totalReceived],
            ['label' => 'Total Expense', 'value' => (float) $totalExpense],
            ['label' => 'Actual Expense', 'value' => (float) $actualExpense],
            ['label' => 'Total Lent', 'value' => (float) $totalLent],
        ];
    }
}
