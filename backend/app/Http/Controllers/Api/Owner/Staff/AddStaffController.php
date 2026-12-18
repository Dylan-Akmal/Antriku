<?php

namespace App\Http\Controllers\Api\Owner\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\AddStaffRequest;
use App\Http\Resources\StaffResource;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddStaffController extends Controller
{
    public function __invoke(AddStaffRequest $request, Location $location): JsonResponse
    {
        $owner = $request->user();
        $staff = User::where('email', $request->validated('email'))->first();

        if ($staff) {
            // Akun lama hanya boleh dipakai bila ia petugas di tempat lain milik pemilik yang sama.
            $isOwnStaff = $staff->isStaff()
                && $staff->assignedLocations()->where('owner_id', $owner->id)->exists();

            if (! $isOwnStaff) {
                throw ValidationException::withMessages([
                    'email' => 'Email sudah dipakai akun lain.',
                ]);
            }

            if ($location->staff()->where('users.id', $staff->id)->exists()) {
                return response()->json([
                    'message' => 'Petugas sudah ditugaskan di tempat ini.',
                ], 409);
            }
        }

        $staff = DB::transaction(function () use ($request, $location, $staff) {
            $staff ??= User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'phone' => $request->validated('phone'),
                'password' => $request->validated('password'),
                'role' => User::ROLE_STAFF,
            ]);

            $location->staff()->attach($staff->id, ['created_at' => now()]);

            return $staff;
        });

        // Muat ulang lewat relasi agar tanggal penugasan (pivot) ikut terbaca.
        $assigned = $location->staff()
            ->with('currentCounter')
            ->where('users.id', $staff->id)
            ->first();

        return (new StaffResource($assigned))
            ->response()
            ->setStatusCode(201);
    }
}