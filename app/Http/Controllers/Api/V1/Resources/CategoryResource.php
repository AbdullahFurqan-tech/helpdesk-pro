<?php

namespace App\Http\Controllers\Api\V1\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'department_id' => $this->department_id,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'department' => $this->whenLoaded('department', fn () => $this->department ? new DepartmentResource($this->department) : null),
            'tickets_count' => $this->whenCounted('tickets'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
