<?php

namespace App\Http\Controllers\Api\Owner\Locations;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\Request;

class PauseLocationController extends Controller
{
    public function __invoke(Request $request, Location $location): LocationResource
    {
        $location->ensureOwnedBy($request->user());

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:150'],
        ], [], [
            'reason' => 'alasan',
        ]);

        $location->update([
            'is_paused' => true,
            'pause_reason' => $validated['reason'] ?? null,
        ]);

        return new LocationResource($location);
    }
}