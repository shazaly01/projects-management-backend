<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type, // client, supplier, etc...
            'phone' => $this->phone,
            'email' => $this->email,
            'tax_number' => $this->tax_number,
            'address' => $this->address,
            // عرض المشاريع المرتبطة فقط إذا تم طلبها
            'projects' => ProjectResource::collection($this->whenLoaded('projects')),
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}
