<?php

namespace App\Http\Controllers\Api\Queue;

use App\Http\Controllers\Controller;
use App\Http\Requests\Queue\TakeTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Location;
use App\Services\Queue\TicketIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class TakeTicketController extends Controller
{
    public function __invoke(TakeTicketRequest $request, Location $location, TicketIssuer $issuer): JsonResponse
    {
        $user = $request->user('sanctum');

        if ($user && ! $user->isCustomer()) {
            return response()->json([
                'message' => 'Hanya pelanggan yang dapat mengambil nomor antrean.',
            ], 403);
        }

        $service = $location->services()
            ->whereKey($request->validated('service_id'))
            ->where('is_active', true)
            ->first();

        if (! $service) {
            throw ValidationException::withMessages([
                'service_id' => 'Layanan tidak tersedia di tempat ini.',
            ]);
        }

        $holder = $user
            ? ['user_id' => $user->id]
            : [
                'guest_id' => $request->validated('guest_id'),
                'guest_name' => $request->validated('guest_name'),
                'guest_phone' => $request->validated('guest_phone'),
            ];

        $ticket = $issuer->issue(
            $location,
            $service,
            $holder,
            $request->validated('source') ?? 'web',
        );

        $ticket->load(['service', 'location']);

        return (new TicketResource($ticket))
            ->response()
            ->setStatusCode(201);
    }
}