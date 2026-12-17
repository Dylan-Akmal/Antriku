<?php

namespace App\Http\Controllers\Api\Owner\Locations;

use App\Http\Controllers\Controller;
use App\Models\CounterReservation;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeleteLocationController extends Controller
{
    public function __invoke(Request $request, Location $location): JsonResponse
    {
        $location->ensureOwnedBy($request->user());

        $hasActiveTickets = $location->tickets()->active()->exists();

        $hasActiveReservations = $location->reservations()
            ->whereIn('counter_reservations.status', CounterReservation::BLOCKING_STATUSES)
            ->whereDate('counter_reservations.reserved_date', '>=', today())
            ->exists();

        if ($hasActiveTickets || $hasActiveReservations) {
            return response()->json([
                'message' => 'Masih ada antrean atau reservasi aktif.',
            ], 409);
        }

        DB::transaction(function () use ($location) {
            // Tiket dihapus lebih dulu karena kolom service_id di tiket memakai restrictOnDelete.
            $location->tickets()->delete();
            $location->delete();
        });

        return response()->json([
            'message' => 'Tempat berhasil dihapus.',
        ]);
    }
}