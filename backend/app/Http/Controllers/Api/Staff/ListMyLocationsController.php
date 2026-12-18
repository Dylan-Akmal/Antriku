<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffLocationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListMyLocationsController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $locations = $request->user()
            ->assignedLocations()
            ->with([
                'counters' => fn ($query) => $query->orderBy('name'),
                'counters.currentStaff',
                'counters.services',
            ])
            ->orderBy('name')
            ->get();

        return StaffLocationResource::collection($locations);
    }
}