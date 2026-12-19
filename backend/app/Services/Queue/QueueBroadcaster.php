<?php

namespace App\Services\Queue;

use App\Events\QueueUpdated;
use App\Events\TicketCalled;
use App\Events\TicketStatusChanged;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use App\Services\Push\TicketNotifier;

/**
 * Menyusun isi pesan realtime. Kegagalan kirim (mis. Reverb mati) hanya dicatat,
 * tidak menggagalkan proses antrean.
 */
class QueueBroadcaster
{
    public function __construct(private readonly TicketNotifier $notifier) {}

    public function ticketCalled(Ticket $ticket): void
    {
        $ticket->loadMissing('counter');
        $service = Service::withTrashed()->find($ticket->service_id);

        rescue(fn () => TicketCalled::dispatch($ticket->location_id, [
            'ticket' => [
                'id' => $ticket->id,
                'code' => $ticket->code,
                'is_priority' => (bool) $ticket->is_priority,
            ],
            'service' => [
                'id' => $service->id,
                'name' => $service->name,
                'prefix' => $service->prefix,
            ],
            'counter' => [
                'id' => $ticket->counter->id,
                'name' => $ticket->counter->name,
            ],
            'call_count' => (int) $ticket->call_count,
            'called_at' => Carbon::parse($ticket->last_called_at)->toIso8601String(),
        ]));

        rescue(fn () => $this->notifier->ticketCalled($ticket));
        $this->ticketChanged($ticket);
    }

    public function ticketChanged(Ticket $ticket): void
    {
        $ticket->loadMissing('counter');

        rescue(fn () => TicketStatusChanged::dispatch($ticket->public_token, [
            'id' => $ticket->id,
            'code' => $ticket->code,
            'status' => $ticket->status,
            'call_count' => (int) $ticket->call_count,
            'counter' => $ticket->counter ? [
                'id' => $ticket->counter->id,
                'name' => $ticket->counter->name,
            ] : null,
        ]));

        $this->queueUpdated($ticket->location_id);
    }

    public function queueUpdated(int $locationId): void
    {
        $today = today()->toDateString();

        $waitingCounts = Ticket::query()
            ->where('location_id', $locationId)
            ->whereDate('queue_date', $today)
            ->where('status', Ticket::STATUS_WAITING)
            ->selectRaw('service_id, count(*) as waiting_count')
            ->groupBy('service_id')
            ->pluck('waiting_count', 'service_id');

        $services = Service::query()
            ->where('location_id', $locationId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'name', 'prefix'])
            ->map(fn (Service $service) => [
                'service_id' => $service->id,
                'name' => $service->name,
                'prefix' => $service->prefix,
                'waiting_count' => (int) ($waitingCounts[$service->id] ?? 0),
            ])
            ->values()
            ->all();

        $nowServing = Ticket::query()
            ->with('counter')
            ->where('location_id', $locationId)
            ->whereDate('queue_date', $today)
            ->whereIn('status', [Ticket::STATUS_CALLED, Ticket::STATUS_SERVING])
            ->orderBy('last_called_at')
            ->get()
            ->map(fn (Ticket $item) => [
                'code' => $item->code,
                'status' => $item->status,
                'counter' => $item->counter?->name,
            ])
            ->values()
            ->all();

        rescue(fn () => QueueUpdated::dispatch($locationId, [
            'location_id' => $locationId,
            'services' => $services,
            'now_serving' => $nowServing,
            'updated_at' => now()->toIso8601String(),
        ]));

        rescue(fn () => $this->notifier->checkNearTurn($locationId));
    }
}