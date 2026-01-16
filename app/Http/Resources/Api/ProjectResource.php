<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
   public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'location' => $this->location,

            // الأرقام المالية
            'contract_value' => (float) $this->contract_value,
            'estimated_cost' => (float) $this->estimated_cost,

            // القيم المحسوبة
            'total_collected' => (float) ($this->total_collected ?? 0),
            'total_expenses' => (float) ($this->total_expenses ?? 0),

            // --- [إضافات جديدة] ---
            'expense_percentage' => $this->expense_percentage, // النسبة (تعمل الآن بسبب Accessor)
            'warning_threshold' => (float) $this->warning_threshold, // حد التنبيه الخاص بالمشروع
            'financial_status' => $this->financial_status, // الحالة: safe, warning, danger
            // -----------------------

            'start_date' => $this->start_date ? $this->start_date->format('Y-m-d') : null,
            'end_date' => $this->end_date ? $this->end_date->format('Y-m-d') : null,
            'status' => $this->status,

            // العلاقات
            'owner' => new PartyResource($this->whenLoaded('owner')),
            'attachments' => DocumentResource::collection($this->whenLoaded('attachments')),

            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
