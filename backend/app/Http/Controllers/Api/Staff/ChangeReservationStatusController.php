<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\CounterReservation;
use App\Services\Queue\ReservationDesk;
use Illuminate\Http\Request;

class ChangeReservationStatusController extends Controller
{
    private const MESSAGES = [
        'check-in' => 'Pelanggan reservasi sudah hadir.',
        'complete' => 'Reservasi selesai.',
        'cancel' => 'Reservasi dibatalkan.',
        'no-show' => 'Reservasi ditandai tidak hadir.',
    ];

    public function __invoke(
        Request $request,
        CounterReservation $reservation,
        string $action,
        ReservationDesk $desk,
    ): ReservationResource {
        $reservation->load('counter');

        $assigned = $request->user()->assignedLocations()
            ->whereKey($reservation->counter->location_id)
            ->exists();
        abort_unless($assigned, 404);

        $reservation = $desk->changeStatus($reservation, $action);

        return (new ReservationResource($reservation))
            ->additional(['message' => self::MESSAGES[$action]]);
    }
}