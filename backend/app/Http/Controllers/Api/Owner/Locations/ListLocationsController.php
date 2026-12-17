<?php

namespace App\Http\Controllers\Api\Owner\Locations;

use App\Http\Controllers\Controller;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListLocationsController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $locations = Location::ownedBy($request->user())
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->input('search').'%');
            })
            ->withCount(['services', 'counters'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return LocationResource::collection($locations);
    }
}