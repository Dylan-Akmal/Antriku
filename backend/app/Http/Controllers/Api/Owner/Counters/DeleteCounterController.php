<?php

namespace App\Http\Controllers\Api\Owner\Counters;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\CounterReservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeleteCounterController extends Controller
{
    public function __invoke(Request $request, Counter $counter): JsonResponse
    {
        $counter->ensureOwnedBy($request->user());

        if ($counter->status !== Counter::STATUS_CLOSED) {
            return response()->json([
                'message' => 'Tutup loket terlebih dahulu sebelum menghapus.',
            ], 409);
        }

        if ($counter->tickets()->active()->exists()) {
            return response()->json([
                'message' => 'Loket masih memiliki antrean aktif.',
            ], 409);
        }

        $hasUpcomingReservation = $counter->reservations()
            ->whereIn('status', CounterReservation::BLOCKING_STATUSES)
            ->whereDate('reserved_date', '>=', today())
            ->exists();

        if ($hasUpcomingReservation) {
            return response()->json([
                'message' => 'Loket masih memiliki reservasi mendatang.',
            ], 409);
        }

        DB::transaction(function () use ($counter) {
            $counter->services()->detach();
            $counter->delete();
        });

        return response()->json([
            'message' => 'Loket berhasil dihapus.',
        ]);
    }
}