<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Counter;
use App\Services\Queue\QueueCaller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CallNextController extends Controller
{
    public function __invoke(Request $request, Counter $counter, QueueCaller $caller): JsonResponse
    {
        $ticket = $caller->callNext($counter, $request->user());

        if (! $ticket) {
            return response()->json([
                'data' => null,
                'message' => 'Tidak ada antrean yang menunggu.',
            ]);
        }

        $ticket->load(['service', 'location', 'counter']);

        return (new TicketResource($ticket))
            ->additional(['message' => "Memanggil {$ticket->code} ke {$ticket->counter->name}."])
            ->response();
    }
}