<?php

namespace App\Http\Requests\ExpenseCategory;

use App\Models\ExpenseCategory;
use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', ExpenseCategory::class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100|unique:expense_categories,name',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'اسم البند مطلوب.',
            'name.unique' => 'هذا البند موجود مسبقاً.',
        ];
    }
}
