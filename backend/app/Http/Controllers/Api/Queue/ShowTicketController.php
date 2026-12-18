<?php

namespace App\Http\Controllers\Api\Queue;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\Queue\EtaCalculator;

class ShowTicketController extends Controller
{
    public function __invoke(Ticket $ticket, EtaCalculator $eta): TicketResource
    {
        $ticket->load([
            'service' => fn ($query) => $query->withTrashed(),
            'location',
            'counter',
        ]);

        return (new TicketResource($ticket))
            ->additional(['queue' => $eta->forTicket($ticket)]);
    }
}