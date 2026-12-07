<?php

namespace App\Http\Controllers\Api\V1\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'subject' => $this->subject,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'user_id' => $this->user_id,
            'assigned_to' => $this->assigned_to,
            'department_id' => $this->department_id,
            'category_id' => $this->category_id,
            'requester' => $this->whenLoaded('requester', fn () => new UserResource($this->requester)),
            'agent' => $this->whenLoaded('agent', fn () => new UserResource($this->agent)),
            'department' => $this->whenLoaded('department', fn () => new DepartmentResource($this->department)),
            'category' => $this->whenLoaded('category', fn () => new CategoryResource($this->category)),
            'latestReply' => $this->whenLoaded('latestReply', fn () => new TicketReplyResource($this->latestReply)),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
