<?php

namespace App\Http\Controllers\Api\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicLocationDetailResource;
use App\Models\Location;

class ViewLocationController extends Controller
{
    public function __invoke(Location $location): PublicLocationDetailResource
    {
        $location->load([
            'hours',
            'services' => fn ($query) => $query->where('is_active', true),
        ]);

        return new PublicLocationDetailResource($location);
    }
}