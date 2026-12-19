<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\WalkInTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Location;
use App\Services\Queue\TicketIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class IssueWalkInTicketController extends Controller
{
    public function __invoke(WalkInTicketRequest $request, Location $location, TicketIssuer $issuer): JsonResponse
    {
        $service = $location->services()
            ->whereKey($request->validated('service_id'))
            ->where('is_active', true)
            ->first();

        if (! $service) {
            throw ValidationException::withMessages([
                'service_id' => 'Layanan tidak tersedia di tempat ini.',
            ]);
        }

        $ticket = $issuer->issue(
            $location,
            $service,
            [
                'guest_name' => $request->validated('guest_name'),
                'guest_phone' => $request->validated('guest_phone'),
            ],
            'walk_in',
            $request->boolean('is_priority'),
            $request->validated('priority_reason'),
        );

        $ticket->load(['service', 'location']);

        return (new TicketResource($ticket))
            ->additional(['message' => "Tiket {$ticket->code} dibuat."])
            ->response()
            ->setStatusCode(201);
    }
}