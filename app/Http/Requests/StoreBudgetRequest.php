<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreBudgetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $user = $this->user();
        
        return [
            'category' => [
                'required',
                'string',
                Rule::unique('budgets')->where(function ($query) use ($user) {
                    return $query->where('user_id', $user->id)
                        ->where('month', $this->month ?? now()->month)
                        ->where('year', $this->year ?? now()->year);
                }),
            ],
            'limit' => 'required|numeric|min:0',
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'category.unique' => 'A budget for this category already exists for the selected period.',
            'category.required' => 'Please select a category.',
            'limit.required' => 'Please enter a budget limit.',
            'limit.numeric' => 'The limit must be a valid number.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();
        $firstError = $errors->first();

        throw new HttpResponseException(
            errorResponse($firstError, 422, $errors)
        );
    }
}
