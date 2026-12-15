<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'route_id'   => $this->route_id,
            'departs_at' => $this->departs_at->toIso8601String(),
            'bus_number' => $this->bus_number,
            'price'      => $this->price,
        ];
    }
}
