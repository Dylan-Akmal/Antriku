<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** @mixin \App\Models\Location */
class PublicLocationDetailResource extends PublicLocationResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'hours' => LocationHourResource::collection($this->whenLoaded('hours')),
            'services' => $this->whenLoaded('services', fn () => $this->services
                ->map(fn ($service) => [
                    'id' => $service->id,
                    'name' => $service->name,
                    'prefix' => $service->prefix,
                    'default_service_minutes' => $service->default_service_minutes,
                ])
                ->values()),
        ]);
    }
}