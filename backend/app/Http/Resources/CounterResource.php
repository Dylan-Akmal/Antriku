<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Counter */
class CounterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'name' => $this->name,
            'status' => $this->status,
            'opened_at' => $this->opened_at?->toIso8601String(),
            'current_staff' => $this->whenLoaded('currentStaff', fn () => $this->currentStaff ? [
                'id' => $this->currentStaff->id,
                'name' => $this->currentStaff->name,
            ] : null),
            'services' => $this->whenLoaded('services', fn () => $this->services->map(fn ($service) => [
                'id' => $service->id,
                'name' => $service->name,
                'prefix' => $service->prefix,
            ])->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}