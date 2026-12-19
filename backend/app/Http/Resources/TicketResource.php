<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\Ticket */
class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $iso = fn ($value) => $value ? Carbon::parse($value)->toIso8601String() : null;

        return [
            'id' => $this->id,
            'code' => $this->code,
            'number' => $this->number,
            'status' => $this->status,
            'source' => $this->source,
            'is_priority' => (bool) $this->is_priority,
            'priority_reason' => $this->priority_reason,
            'queue_date' => Carbon::parse($this->queue_date)->toDateString(),
            'public_token' => $this->public_token,
            'guest_name' => $this->guest_name,
            'call_count' => $this->call_count ?? 0,
            'taken_at' => $iso($this->taken_at),
            'last_called_at' => $iso($this->last_called_at),
            'rating' => $this->rating,
            'rating_comment' => $this->rating_comment,
            'rated_at' => $iso($this->rated_at),
            'service' => $this->whenLoaded('service', fn () => [
                'id' => $this->service->id,
                'name' => $this->service->name,
                'prefix' => $this->service->prefix,
            ]),
            'location' => $this->whenLoaded('location', fn () => [
                'id' => $this->location->id,
                'name' => $this->location->name,
                'slug' => $this->location->slug,
                'unit_label' => $this->location->unit_label,
            ]),
            'counter' => $this->whenLoaded('counter', fn () => $this->counter ? [
                'id' => $this->counter->id,
                'name' => $this->counter->name,
            ] : null),
        ];
    }
}