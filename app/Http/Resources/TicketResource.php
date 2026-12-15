<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'status'      => $this->status,
            'category'    => $this->category,
            'priority'    => $this->priority,
            'ai_summary'  => $this->ai_summary,
            'ai_source'   => $this->ai_source,
            'assignee'    => $this->assignee ? ['id' => $this->assignee->id, 'name' => $this->assignee->name] : null,
            'created_at'  => $this->created_at->toIso8601String(),
            'updated_at'  => $this->updated_at->toIso8601String(),
        ];
    }
}
