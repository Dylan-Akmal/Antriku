<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Location */
class StaffLocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'unit_label' => $this->unit_label,
            'is_paused' => $this->is_paused,
            'pause_reason' => $this->pause_reason,
            'counters' => CounterResource::collection($this->whenLoaded('counters')),
        ];
    }
}