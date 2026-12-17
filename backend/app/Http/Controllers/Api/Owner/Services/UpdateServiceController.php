<?php

namespace App\Http\Controllers\Api\Owner\Services;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\SaveServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;

class UpdateServiceController extends Controller
{
    public function __invoke(SaveServiceRequest $request, Service $service): ServiceResource
    {
        $service->update($request->validated());

        $service->loadCount('counters');

        return new ServiceResource($service);
    }
}