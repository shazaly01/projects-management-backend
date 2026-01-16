<?php

namespace App\Http\Requests\Party;

use App\Models\Party;
use Illuminate\Foundation\Http\FormRequest;

class StorePartyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Party::class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'type' => 'required|in:client,supplier,subcontractor,employee',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255|unique:parties,email',
            'tax_number' => 'nullable|string|max:50|unique:parties,tax_number',
            'address' => 'nullable|string',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'اسم الجهة مطلوب.',
            'type.required' => 'نوع الجهة مطلوب (عميل، مورد، مقاول، موظف).',
            'email.unique' => 'البريد الإلكتروني مسجل مسبقاً لجهة أخرى.',
            'tax_number.unique' => 'الرقم الضريبي مسجل مسبقاً.',
        ];
    }
}
