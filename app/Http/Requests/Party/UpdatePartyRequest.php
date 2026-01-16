<?php

namespace App\Http\Requests\Party;

use App\Models\Party;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePartyRequest extends FormRequest
{
    public function authorize(): bool
    {
        // $this->party : لأننا نستخدم Route Model Binding
        return $this->user()->can('update', $this->party);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'type' => 'required|in:client,supplier,subcontractor,employee',
            'phone' => 'nullable|string|max:20',
            // استثناء الـ ID الحالي عند التحقق من التكرار
            'email' => 'nullable|email|max:255|unique:parties,email,' . $this->party->id,
            'tax_number' => 'nullable|string|max:50|unique:parties,tax_number,' . $this->party->id,
            'address' => 'nullable|string',
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'اسم الجهة مطلوب.',
            'email.unique' => 'البريد الإلكتروني مسجل مسبقاً لجهة أخرى.',
            'tax_number.unique' => 'الرقم الضريبي مسجل مسبقاً.',
        ];
    }
}
