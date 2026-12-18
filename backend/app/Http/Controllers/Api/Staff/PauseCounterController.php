<?php

namespace App\Http\Controllers\Api\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\CounterResource;
use App\Models\Counter;
use App\Services\Queue\CounterDesk;
use Illuminate\Http\Request;

class PauseCounterController extends Controller
{
    public function __invoke(Request $request, Counter $counter, CounterDesk $desk): CounterResource
    {
        $counter = $desk->pause($counter, $request->user());

        return (new CounterResource($counter->load(['currentStaff', 'services'])))
            ->additional(['message' => 'Loket dijeda sementara.']);
    }
}