<?php

namespace App\Http\Controllers\Api\Owner\Locations;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\Request;

class ResumeLocationController extends Controller
{
    public function __invoke(Request $request, Location $location): LocationResource
    {
        $location->ensureOwnedBy($request->user());

        $location->update([
            'is_paused' => false,
            'pause_reason' => null,
        ]);

        return new LocationResource($location);
    }
}