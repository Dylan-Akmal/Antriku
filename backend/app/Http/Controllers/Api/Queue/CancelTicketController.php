<?php

namespace App\Http\Controllers\Api\Queue;

use App\Exceptions\QueueRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\Queue\QueueBroadcaster;

class CancelTicketController extends Controller
{
    public function __invoke(Ticket $ticket, QueueBroadcaster $broadcaster): TicketResource
    {
        if ($ticket->status === Ticket::STATUS_SERVING) {
            throw new QueueRuleException('Antrean sedang dilayani dan tidak bisa dibatalkan.');
        }

        if (! $ticket->isActive()) {
            throw new QueueRuleException('Antrean ini sudah tidak aktif.');
        }

        $ticket->forceFill([
            'status' => Ticket::STATUS_CANCELLED,
            'finished_at' => now(),
        ])->save();

        $broadcaster->ticketChanged($ticket);

        $ticket->load([
            'service' => fn ($query) => $query->withTrashed(),
            'location',
            'counter',
        ]);

        return (new TicketResource($ticket))
            ->additional(['message' => 'Antrean dibatalkan.']);
    }
}