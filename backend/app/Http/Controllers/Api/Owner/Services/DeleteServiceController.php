<?php

namespace App\Http\Controllers\Api\Owner\Services;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeleteServiceController extends Controller
{
    public function __invoke(Request $request, Service $service): JsonResponse
    {
        $service->ensureOwnedBy($request->user());

        if ($service->tickets()->active()->exists()) {
            return response()->json([
                'message' => 'Layanan masih memiliki antrean aktif.',
            ], 409);
        }

        $hasHistory = $service->tickets()->exists();

        DB::transaction(function () use ($service, $hasHistory) {
            $service->counters()->detach();

            if ($hasHistory) {
                // Riwayat tiket tetap merujuk layanan ini, jadi cukup disembunyikan.
                $service->update(['is_active' => false]);
                $service->delete();
            } else {
                $service->forceDelete();
            }
        });

        return response()->json([
            'message' => $hasHistory
                ? 'Layanan dinonaktifkan karena memiliki riwayat antrean.'
                : 'Layanan berhasil dihapus.',
        ]);
    }
}