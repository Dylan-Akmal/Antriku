<?php

namespace App\Http\Resources;

use App\Models\LocationHour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\LocationHour */
class LocationHourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'day_of_week' => $this->day_of_week,
            'day_name' => LocationHour::DAY_NAMES[$this->day_of_week] ?? null,
            'is_closed' => $this->is_closed,
            'open_time' => $this->open_time ? substr($this->open_time, 0, 5) : null,
            'close_time' => $this->close_time ? substr($this->close_time, 0, 5) : null,
        ];
    }
}