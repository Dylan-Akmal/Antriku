<?php

namespace App\Http\Controllers\Api\Owner\Locations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateLocationHoursRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Support\Facades\DB;

class UpdateLocationHoursController extends Controller
{
    public function __invoke(UpdateLocationHoursRequest $request, Location $location): LocationResource
    {
        DB::transaction(function () use ($request, $location) {
            foreach ($request->validated('hours') as $hour) {
                $closed = (bool) $hour['is_closed'];

                $location->hours()->updateOrCreate(
                    ['day_of_week' => $hour['day_of_week']],
                    [
                        'is_closed' => $closed,
                        'open_time' => $closed ? null : ($hour['open_time'] ?? null),
                        'close_time' => $closed ? null : ($hour['close_time'] ?? null),
                    ],
                );
            }
        });

        $location->load('hours')->loadCount(['services', 'counters']);

        return new LocationResource($location);
    }
}