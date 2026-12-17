<?php

namespace App\Http\Controllers\Api\Owner\Services;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListServicesController extends Controller
{
    public function __invoke(Request $request, Location $location): AnonymousResourceCollection
    {
        $location->ensureOwnedBy($request->user());

        $services = $location->services()
            ->withCount('counters')
            ->orderBy('id')
            ->get();

        return ServiceResource::collection($services);
    }
}