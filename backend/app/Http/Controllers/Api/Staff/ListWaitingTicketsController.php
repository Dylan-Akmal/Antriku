<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\TicketResource;
use App\Models\Location;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListWaitingTicketsController extends Controller
{
    /**
     * Daftar tiket menunggu hari ini di satu tempat, urut sesuai waktu ambil.
     * Berbeda dari antrean publik, daftar ini memuat id dan nama tamu.
     */
    public function __invoke(Request $request, Location $location): AnonymousResourceCollection
    {
        $assigned = $request->user()->assignedLocations()->whereKey($location->id)->exists();
        abort_unless($assigned, 404);

        $tickets = Ticket::query()
            ->with('service')
            ->where('location_id', $location->id)
            ->forToday()
            ->where('status', Ticket::STATUS_WAITING)
            ->orderBy('id')
            ->get();

        return TicketResource::collection($tickets);
    }
}