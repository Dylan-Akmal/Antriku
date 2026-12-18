<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\Queue\QueueCaller;
use Illuminate\Http\Request;

class RecallTicketController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, QueueCaller $caller): TicketResource
    {
        $ticket = $caller->recall($ticket, $request->user());
        $ticket->load(['service', 'location', 'counter']);

        return (new TicketResource($ticket))
            ->additional(['message' => "Memanggil ulang {$ticket->code} ke {$ticket->counter->name}."]);
    }
}