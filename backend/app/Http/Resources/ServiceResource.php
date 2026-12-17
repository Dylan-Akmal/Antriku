<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Service */
class ServiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'location_id' => $this->location_id,
            'name' => $this->name,
            'prefix' => $this->prefix,
            'daily_quota' => $this->daily_quota,
            'max_recalls' => $this->max_recalls,
            'priority_interval' => $this->priority_interval,
            'notify_before_count' => $this->notify_before_count,
            'notify_before_minutes' => $this->notify_before_minutes,
            'default_service_minutes' => $this->default_service_minutes,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'counters_count' => $this->whenCounted('counters'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}