<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $trip = $this->trip;

        return [
            'id'            => $this->id,
            'customer_name' => $this->customer_name,
            'notes'         => $this->notes,
            'status'        => $this->status,
            'route'         => [
                'id'          => $trip->route->id,
                'origin'      => $trip->route->origin,
                'destination' => $trip->route->destination,
            ],
            'trip'          => [
                'id'         => $trip->id,
                'departs_at' => $trip->departs_at->toIso8601String(),
                'bus_number' => $trip->bus_number,
                'price'      => $trip->price,
            ],
            'seats'         => $this->seats->pluck('seat_label')->sort(SORT_NATURAL)->values(),
            'assignee'      => $this->assignee ? ['id' => $this->assignee->id, 'name' => $this->assignee->name] : null,
            'ai_summary'    => $this->ai_summary,
            'ai_category'   => $this->ai_category,
            'ai_source'     => $this->ai_source,
            'created_at'    => $this->created_at->toIso8601String(),
        ];
    }
}
