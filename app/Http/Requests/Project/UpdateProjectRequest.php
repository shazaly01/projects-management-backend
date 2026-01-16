<?php

namespace App\Http\Requests\Project;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->project);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'owner_id' => 'required|exists:parties,id',
            'location' => 'nullable|string',
            'contract_value' => 'required|numeric|min:0',
            'estimated_cost' => 'required|numeric|min:0',
            'warning_threshold' => 'nullable|numeric|min:1|max:100',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:pending,active,completed,suspended',
        ];
    }

     public function messages()
    {
        return [
            'name.required' => 'اسم المشروع مطلوب.',
            'owner_id.exists' => 'المالك المختار غير موجود.',
        ];
    }
}
