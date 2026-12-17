<?php

namespace App\Http\Controllers\Api\Owner\Counters;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveCounterRequest;
use App\Http\Resources\CounterResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class CreateCounterController extends Controller
{
    public function __invoke(SaveCounterRequest $request, Location $location): JsonResponse
    {
        $counter = DB::transaction(function () use ($request, $location) {
            $counter = $location->counters()->create([
                'name' => $request->validated('name'),
            ]);

            $counter->services()->sync($request->validated('service_ids'));

            return $counter;
        });

        $counter->load(['services', 'currentStaff']);

        return (new CounterResource($counter))
            ->response()
            ->setStatusCode(201);
    }
}