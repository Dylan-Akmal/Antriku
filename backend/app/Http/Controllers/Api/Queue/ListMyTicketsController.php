<?php

namespace App\Http\Controllers\Api\Queue;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListMyTicketsController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $tickets = $request->user()
            ->tickets()
            ->with([
                'service' => fn ($query) => $query->withTrashed(),
                'location',
                'counter',
            ])
            ->orderByDesc('queue_date')
            ->orderByDesc('id')
            ->paginate(15);

        return TicketResource::collection($tickets);
    }
}