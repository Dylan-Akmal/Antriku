<?php

namespace App\Http\Controllers\Api\Devices;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegisterDeviceController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $request->merge(['guest_id' => $request->header('X-Guest-Id')]);

        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['required', Rule::in(['android', 'ios'])],
            'guest_id' => [$user ? 'nullable' : 'required', 'uuid'],
        ], [
            'guest_id.required' => 'Identitas perangkat tamu (X-Guest-Id) wajib dikirim.',
        ]);

        // Token yang sama didaftarkan ulang: perbarui pemiliknya, jangan duplikasi.
        $device = DeviceToken::query()->firstOrNew(['token' => $validated['token']]);
        $device->forceFill([
            'user_id' => $user?->id,
            'guest_id' => $validated['guest_id'] ?? null,
            'platform' => $validated['platform'],
            'last_seen_at' => now(),
        ])->save();

        return response()->json(['message' => 'Perangkat terdaftar.']);
    }
}