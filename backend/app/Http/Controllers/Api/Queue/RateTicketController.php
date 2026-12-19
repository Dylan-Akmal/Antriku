<?php

namespace App\Http\Controllers\Api\Queue;

use App\Exceptions\QueueRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RateTicketController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket): TicketResource
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ], [], [
            'rating' => 'nilai',
            'comment' => 'komentar',
        ]);

        if ($ticket->status !== Ticket::STATUS_DONE) {
            throw new QueueRuleException('Hanya antrean yang sudah selesai yang bisa dinilai.');
        }

        if ($ticket->rated_at) {
            throw new QueueRuleException('Antrean ini sudah dinilai.');
        }

        if ($ticket->finished_at && Carbon::parse($ticket->finished_at)->lt(now()->subDays(7))) {
            throw new QueueRuleException('Batas waktu penilaian sudah lewat.');
        }

        $ticket->forceFill([
            'rating' => $validated['rating'],
            'rating_comment' => $validated['comment'] ?? null,
            'rated_at' => now(),
        ])->save();

        $ticket->load([
            'service' => fn ($query) => $query->withTrashed(),
            'location',
            'counter',
        ]);

        return (new TicketResource($ticket))
            ->additional(['message' => 'Terima kasih atas penilaian Anda.']);
    }
}