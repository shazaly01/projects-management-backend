<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'project_name' => $this->whenLoaded('project', function() {
                return $this->project->name;
            }),
            'type' => $this->type, // expense / income
            'amount' => (float) $this->amount, // تحويل الرقم لـ float لضمان التنسيق
            'date' => $this->date->format('Y-m-d'), // تاريخ السند فقط
            'payment_method' => $this->payment_method,
            'description' => $this->description,

            // العلاقات
            'category' => new ExpenseCategoryResource($this->whenLoaded('category')),
            'party' => new PartyResource($this->whenLoaded('party')),
            'invoice' => new DocumentResource($this->whenLoaded('invoice')), // صورة الفاتورة

            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
