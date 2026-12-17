<?php

namespace App\Http\Controllers\Api\Owner\Counters;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveCounterRequest;
use App\Http\Resources\CounterResource;
use App\Models\Counter;
use Illuminate\Support\Facades\DB;

class UpdateCounterController extends Controller
{
    public function __invoke(SaveCounterRequest $request, Counter $counter): CounterResource
    {
        DB::transaction(function () use ($request, $counter) {
            $counter->update(['name' => $request->validated('name')]);
            $counter->services()->sync($request->validated('service_ids'));
        });

        $counter->load(['services', 'currentStaff']);

        return new CounterResource($counter);
    }
}