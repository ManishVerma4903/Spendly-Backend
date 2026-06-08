<?php

namespace App\Http\Requests;

use App\Enums\ExpenseType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseRequest extends FormRequest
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
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
            'user_share' => ['nullable', 'numeric', 'min:0'],
            'type' => ['sometimes', Rule::in(ExpenseType::all())],
            'transaction_type' => ['sometimes', Rule::in(['debit', 'credit'])],
            'category' => ['sometimes', 'string', 'max:255'],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'expense_date' => ['sometimes', 'date'],
            'total_persons' => ['exclude_unless:type,group', 'required_with:type', 'integer', 'min:2'],
            'participants' => ['sometimes', 'array'],
            'participants.*.name' => ['required_with:participants', 'string', 'max:255'],
            'participants.*.amount' => ['required_with:participants', 'numeric', 'min:0'],
        ];
    }
}
