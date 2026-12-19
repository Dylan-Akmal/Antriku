<?php

namespace App\Http\Controllers\Api\Staff;

use App\Exceptions\QueueRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\Queue\QueueBroadcaster;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarkPriorityController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket, QueueBroadcaster $broadcaster): TicketResource
    {
        $assigned = $request->user()->assignedLocations()->whereKey($ticket->location_id)->exists();
        abort_unless($assigned, 404);

        $validated = $request->validate([
            'priority_reason' => ['required', Rule::in(Ticket::PRIORITY_REASONS)],
        ], [
            'priority_reason.required' => 'Alasan prioritas wajib dipilih.',
        ]);

        if ($ticket->status !== Ticket::STATUS_WAITING) {
            throw new QueueRuleException('Hanya antrean yang masih menunggu yang bisa dijadikan prioritas.');
        }

        $ticket->forceFill([
            'is_priority' => true,
            'priority_reason' => $validated['priority_reason'],
        ])->save();

        $broadcaster->ticketChanged($ticket);

        $ticket->load(['service', 'location']);

        return (new TicketResource($ticket))
            ->additional(['message' => "{$ticket->code} dijadikan antrean prioritas."]);
    }
}