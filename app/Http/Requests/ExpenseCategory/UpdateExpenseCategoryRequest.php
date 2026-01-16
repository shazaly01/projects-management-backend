<?php

namespace App\Http\Requests\ExpenseCategory;

use App\Models\ExpenseCategory;
use Illuminate\Foundation\Http\FormRequest;

class UpdateExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->expenseCategory);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:100|unique:expense_categories,name,' . $this->expenseCategory->id,
        ];
    }

    public function messages()
    {
        return [
            'name.unique' => 'هذا البند موجود مسبقاً.',
        ];
    }
}
