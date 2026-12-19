<?php

namespace App\Http\Controllers\Api\Queue;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\Queue\QueueSnapshot;
use Illuminate\Http\JsonResponse;

class ShowQueueController extends Controller
{
    public function __invoke(Location $location, QueueSnapshot $snapshot): JsonResponse
    {
        return response()->json($snapshot->for($location));
    }
}