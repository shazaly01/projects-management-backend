<?php

namespace App\Http\Requests\Transaction;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Transaction::class);
    }

    public function rules(): array
    {
        return [
            'project_id' => 'required|exists:projects,id',
            'type' => 'required|in:expense,income',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'category_id' => 'nullable|required_if:type,expense|exists:expense_categories,id',
            'party_id' => 'required|exists:parties,id',
            'payment_method' => 'required|in:cash,check,bank_transfer',
            // START: MODIFICATION
            'description' => 'required|string|max:1000',
            // END: MODIFICATION
            'invoice' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120', // 5MB
        ];
    }

    public function messages()
    {
        return [
            'project_id.required' => 'يجب تحديد المشروع.',
            'amount.required' => 'المبلغ مطلوب.',
            'category_id.required_if' => 'يجب تحديد بند المصروف في حالة الصرف.',
            'invoice.max' => 'حجم ملف الفاتورة يجب ألا يتجاوز 5 ميجابايت.',
            // START: ADDITION
            'description.required' => 'حقل البيان (الوصف) مطلوب.',
            // END: ADDITION
        ];
    }
}
