<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\CounterResource;
use App\Http\Resources\ReservationResource;
use App\Http\Resources\TicketResource;
use App\Models\Counter;
use App\Models\Ticket;
use App\Services\Queue\CounterDesk;
use App\Services\Queue\ReservationDesk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShowDeskController extends Controller
{
    public function __invoke(
        Request $request,
        Counter $counter,
        CounterDesk $desk,
        ReservationDesk $reservations,
    ): JsonResponse {
        $desk->ensureAssigned($counter, $request->user());

        $current = $counter->tickets()
            ->whereIn('status', [Ticket::STATUS_CALLED, Ticket::STATUS_SERVING])
            ->with(['service' => fn ($query) => $query->withTrashed(), 'location', 'counter'])
            ->first();

        $waiting = $counter->services()
            ->where('is_active', true)
            ->withCount(['tickets as waiting_count' => fn ($query) => $query
                ->where('status', Ticket::STATUS_WAITING)
                ->whereDate('queue_date', today())])
            ->get()
            ->map(fn ($service) => [
                'service_id' => $service->id,
                'name' => $service->name,
                'prefix' => $service->prefix,
                'waiting_count' => $service->waiting_count,
            ])
            ->values();

        $reservation = $reservations->activeFor($counter);

        return response()->json([
            'counter' => new CounterResource($counter->load(['currentStaff', 'services'])),
            'current_ticket' => $current ? new TicketResource($current) : null,
            'active_reservation' => $reservation ? new ReservationResource($reservation) : null,
            'waiting' => $waiting,
        ]);
    }
}