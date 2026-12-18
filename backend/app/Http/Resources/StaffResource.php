<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/** @mixin \App\Models\User */
class StaffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $assignedAt = $this->pivot?->created_at;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'assigned_at' => $assignedAt ? Carbon::parse($assignedAt)->toIso8601String() : null,
            'current_counter' => $this->whenLoaded('currentCounter', fn () => $this->currentCounter ? [
                'id' => $this->currentCounter->id,
                'name' => $this->currentCounter->name,
                'location_id' => $this->currentCounter->location_id,
                'status' => $this->currentCounter->status,
            ] : null),
        ];
    }
}