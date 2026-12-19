<?php

namespace App\Services\Queue;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;

/**
 * Gambaran antrean satu tempat untuk layar display publik.
 * Tidak memuat data pribadi (nama tamu, nomor HP, public_token).
 */
class QueueSnapshot
{
    private const RECENT_LIMIT = 5;

    public function for(Location $location): array
    {
        $now = now();
        $today = $now->toDateString();

        $location->loadMissing('hours');

        $active = Ticket::query()
            ->with('counter:id,name')
            ->where('location_id', $location->id)
            ->whereDate('queue_date', $today)
            ->whereIn('status', Ticket::ACTIVE_STATUSES)
            ->orderByDesc('last_called_at')
            ->get();

        $calledStatuses = [Ticket::STATUS_CALLED, Ticket::STATUS_SERVING];

        $services = $location->services()
            ->where('is_active', true)
            ->get()
            ->map(function (Service $service) use ($active, $calledStatuses) {
                $tickets = $active->where('service_id', $service->id);

                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'prefix' => $service->prefix,
                    'waiting_count' => $tickets->where('status', Ticket::STATUS_WAITING)->count(),
                    'now_serving' => $tickets
                        ->whereIn('status', $calledStatuses)
                        ->map(fn (Ticket $ticket) => [
                            'code' => $ticket->code,
                            'status' => $ticket->status,
                            'counter' => $ticket->counter?->name,
                        ])
                        ->values(),
                ];
            })
            ->values();

        $counters = $location->counters()
            ->withExists(['reservations as is_reserved' => fn ($query) => $query->activeAt($now)])
            ->orderBy('id')
            ->get()
            ->map(function (Counter $counter) use ($active, $calledStatuses) {
                $current = $active->first(fn (Ticket $ticket) => (int) $ticket->counter_id === $counter->id
                    && in_array($ticket->status, $calledStatuses, true));

                return [
                    'id' => $counter->id,
                    'name' => $counter->name,
                    'status' => $counter->status,
                    'is_reserved' => (bool) $counter->is_reserved,
                    'current_ticket' => $current ? [
                        'code' => $current->code,
                        'status' => $current->status,
                        'service_id' => $current->service_id,
                    ] : null,
                ];
            })
            ->values();

        $recentCalls = Ticket::query()
            ->with(['counter:id,name', 'service:id,name'])
            ->where('location_id', $location->id)
            ->whereDate('queue_date', $today)
            ->whereNotNull('last_called_at')
            ->orderByDesc('last_called_at')
            ->limit(self::RECENT_LIMIT)
            ->get()
            ->map(fn (Ticket $ticket) => [
                'code' => $ticket->code,
                'service' => $ticket->service?->name,
                'counter' => $ticket->counter?->name,
                'status' => $ticket->status,
                'called_at' => $ticket->last_called_at?->toIso8601String(),
            ])
            ->values();

        return [
            'location' => [
                'id' => $location->id,
                'name' => $location->name,
                'slug' => $location->slug,
                'unit_label' => $location->unit_label,
                'is_open' => $location->isOpenAt($now),
                'is_paused' => $location->is_paused,
                'pause_reason' => $location->pause_reason,
            ],
            'services' => $services,
            'counters' => $counters,
            'recent_calls' => $recentCalls,
            'generated_at' => $now->toIso8601String(),
        ];
    }
}