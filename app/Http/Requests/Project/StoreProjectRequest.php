<?php

namespace App\Http\Requests\Project;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Project::class);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'owner_id' => 'required|exists:parties,id', // يجب أن يكون المالك موجوداً
            'location' => 'nullable|string',
            'contract_value' => 'required|numeric|min:0',
            'estimated_cost' => 'required|numeric|min:0',
            'warning_threshold' => 'nullable|numeric|min:1|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'nullable|in:pending,active,completed,suspended',
            // التحقق من الملفات المرفقة (اختياري هنا، يمكن فصله)
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240', // 10MB Max
        ];
    }

    public function messages()
    {
        return [
            'name.required' => 'اسم المشروع مطلوب.',
            'owner_id.required' => 'يجب اختيار مالك للمشروع.',
            'owner_id.exists' => 'المالك المختار غير موجود في السجلات.',
            'contract_value.required' => 'قيمة العقد مطلوبة.',
            'end_date.after_or_equal' => 'تاريخ التسليم يجب أن يكون بعد تاريخ البدء.',
        ];
    }
}
