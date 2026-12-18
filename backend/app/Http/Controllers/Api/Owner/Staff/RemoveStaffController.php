<?php

namespace App\Http\Controllers\Api\Owner\Staff;

use App\Http\Controllers\Controller;
use App\Models\Counter;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RemoveStaffController extends Controller
{
    public function __invoke(Request $request, Location $location, User $user): JsonResponse
    {
        $location->ensureOwnedBy($request->user());

        abort_unless($location->staff()->where('users.id', $user->id)->exists(), 404);

        $counter = $location->counters()->where('current_staff_id', $user->id)->first();

        if ($counter) {
            $isServing = $counter->tickets()
                ->whereIn('status', [Ticket::STATUS_CALLED, Ticket::STATUS_SERVING])
                ->exists();

            if ($isServing) {
                return response()->json([
                    'message' => "Petugas masih melayani antrean di {$counter->name}.",
                ], 409);
            }
        }

        DB::transaction(function () use ($location, $user, $counter) {
            $counter?->update([
                'status' => Counter::STATUS_CLOSED,
                'current_staff_id' => null,
                'opened_at' => null,
            ]);

            $location->staff()->detach($user->id);
        });

        return response()->json([
            'message' => 'Penugasan petugas dicabut.',
        ]);
    }
}