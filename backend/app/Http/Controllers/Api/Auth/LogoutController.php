<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LogoutController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'device_token' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();

        if ($request->filled('device_token')) {
            $user->deviceTokens()->where('token', $request->input('device_token'))->delete();
        }

        $user->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Berhasil keluar.',
        ]);
    }
}