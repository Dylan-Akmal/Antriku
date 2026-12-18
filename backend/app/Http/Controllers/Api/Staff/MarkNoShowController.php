<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\Queue\QueueCaller;
use Illuminate\Http\Request;

class MarkNoShowController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, QueueCaller $caller): TicketResource
    {
        $ticket = $caller->noShow($ticket, $request->user());
        $ticket->load(['service', 'location', 'counter']);

        return (new TicketResource($ticket))
            ->additional(['message' => "{$ticket->code} ditandai tidak hadir."]);
    }
}