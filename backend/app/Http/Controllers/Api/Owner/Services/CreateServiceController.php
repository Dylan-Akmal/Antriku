<?php

namespace App\Http\Controllers\Api\Owner\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;

class CreateServiceController extends Controller
{
    public function __invoke(SaveServiceRequest $request, Location $location): JsonResponse
    {
        $service = $location->services()->create($request->validated());

        $service->loadCount('counters');

        return (new ServiceResource($service))
            ->response()
            ->setStatusCode(201);
    }
}