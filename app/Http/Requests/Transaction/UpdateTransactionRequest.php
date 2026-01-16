<?php

namespace App\Http\Requests\Transaction;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->transaction);
    }

    public function rules(): array
    {
        return [
            'project_id' => 'required|exists:projects,id',
            'type' => 'required|in:expense,income',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'category_id' => 'nullable|exists:expense_categories,id',
            'party_id' => 'required|exists:parties,id',
            'payment_method' => 'required|in:cash,check,bank_transfer',
            // START: MODIFICATION
            'description' => 'required|string|max:1000', // It's good practice to keep max length consistent
            // END: MODIFICATION
        ];
    }

    // It's also good practice to add custom messages here if needed
    public function messages()
    {
        return [
            'description.required' => 'حقل البيان (الوصف) مطلوب.',
        ];
    }
}
