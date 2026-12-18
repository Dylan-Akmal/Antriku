<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Location */
class PublicLocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'category' => $this->category,
            'address' => $this->address,
            'city' => $this->city,
            'unit_label' => $this->unit_label,
            'is_paused' => $this->is_paused,
            'pause_reason' => $this->pause_reason,
            'is_open_now' => $this->whenLoaded('hours', fn () => $this->isOpenAt(now())),
        ];
    }
}