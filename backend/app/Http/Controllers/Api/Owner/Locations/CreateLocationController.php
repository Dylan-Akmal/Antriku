<?php

namespace App\Http\Controllers\Api\Owner\Locations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Models\LocationHour;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CreateLocationController extends Controller
{
    public function __invoke(SaveLocationRequest $request): JsonResponse
    {
        $location = DB::transaction(function () use ($request) {
            $location = $request->user()->ownedLocations()->create([
                ...$request->validated(),
                'slug' => Location::uniqueSlug($request->input('name')),
            ]);

            $location->hours()->createMany(LocationHour::defaults());

            return $location;
        });

        $location->load('hours')->loadCount(['services', 'counters']);

        return (new LocationResource($location))
            ->response()
            ->setStatusCode(201);
    }
}