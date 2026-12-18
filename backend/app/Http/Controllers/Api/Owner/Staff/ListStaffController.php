<?php

namespace App\Http\Controllers\Api\Owner\Staff;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffResource;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ListStaffController extends Controller
{
    public function __invoke(Request $request, Location $location): AnonymousResourceCollection
    {
        $location->ensureOwnedBy($request->user());

        $staff = $location->staff()
            ->with('currentCounter')
            ->orderBy('name')
            ->get();

        return StaffResource::collection($staff);
    }
}