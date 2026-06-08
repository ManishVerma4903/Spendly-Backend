<?php

namespace App\Http\Requests;

use App\Enums\ExpenseType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'user_share' => ['nullable', 'numeric', 'min:0'],
            'type' => ['required', Rule::in(ExpenseType::all())],
            'transaction_type' => ['nullable', Rule::in(['debit', 'credit'])],
            'bank_account_id' => ['nullable', 'integer'],
            'category' => ['required', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'expense_date' => ['required', 'date'],
            'total_persons' => ['exclude_unless:type,group', 'required', 'integer', 'min:2'],
            'participants' => ['exclude_unless:type,group', 'nullable', 'array'],
            'participants.*.name' => ['required_with:participants', 'string', 'max:255'],
            'participants.*.amount' => ['required_with:participants', 'numeric', 'min:0'],
        ];
    }
}
