<?php

namespace App\Http\Controllers\Api\Owner\Locations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;

class UpdateLocationController extends Controller
{
    public function __invoke(SaveLocationRequest $request, Location $location): LocationResource
    {
        // Slug sengaja tidak diubah agar tautan QR dan layar TV tetap berlaku.
        $location->update($request->validated());

        $location->load('hours')->loadCount(['services', 'counters']);

        return new LocationResource($location);
    }
}