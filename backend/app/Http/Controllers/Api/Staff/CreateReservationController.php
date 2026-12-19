<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\SaveReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Location;
use App\Services\Queue\ReservationDesk;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CreateReservationController extends Controller
{
    public function __invoke(SaveReservationRequest $request, Location $location, ReservationDesk $desk): JsonResponse
    {
        $counter = $location->counters()->whereKey($request->validated('counter_id'))->first();

        if (! $counter) {
            throw ValidationException::withMessages([
                'counter_id' => 'Loket tidak ditemukan di tempat ini.',
            ]);
        }

        $reservation = $desk->create($location, $counter, $request->user(), $request->validated());

        return (new ReservationResource($reservation->load('counter')))
            ->additional(['message' => 'Reservasi dibuat.'])
            ->response()
            ->setStatusCode(201);
    }
}