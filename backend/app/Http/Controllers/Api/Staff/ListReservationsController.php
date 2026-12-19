<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\CounterReservation;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListReservationsController extends Controller
{
    public function __invoke(Request $request, Location $location): AnonymousResourceCollection
    {
        $assigned = $request->user()->assignedLocations()->whereKey($location->id)->exists();
        abort_unless($assigned, 404);

        $validated = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $reservations = CounterReservation::query()
            ->with('counter')
            ->whereHas('counter', fn ($query) => $query->where('location_id', $location->id))
            ->whereDate('reserved_date', $validated['date'] ?? today()->toDateString())
            ->orderBy('start_time')
            ->get();

        return ReservationResource::collection($reservations);
    }
}