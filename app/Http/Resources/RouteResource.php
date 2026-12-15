<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'origin'           => $this->origin,
            'destination'      => $this->destination,
            'duration_minutes' => $this->duration_minutes,
        ];
    }
}
