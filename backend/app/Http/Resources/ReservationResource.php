<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\CounterReservation */
class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reserved_date' => Carbon::parse($this->reserved_date)->toDateString(),
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'customer_name' => $this->customer_name,
            'customer_phone' => $this->customer_phone,
            'notes' => $this->notes,
            'status' => $this->status,
            'checked_in_at' => $this->checked_in_at
                ? Carbon::parse($this->checked_in_at)->toIso8601String()
                : null,
            'counter' => $this->whenLoaded('counter', fn () => [
                'id' => $this->counter->id,
                'name' => $this->counter->name,
            ]),
        ];
    }
}