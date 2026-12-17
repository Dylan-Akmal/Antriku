<?php

namespace App\Http\Controllers\Api\Owner\Counters;

use App\Http\Controllers\Controller;
use App\Http\Resources\CounterResource;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListCountersController extends Controller
{
    public function __invoke(Request $request, Location $location): AnonymousResourceCollection
    {
        $location->ensureOwnedBy($request->user());

        $counters = $location->counters()
            ->with(['services', 'currentStaff'])
            ->orderBy('id')
            ->get();

        return CounterResource::collection($counters);
    }
}