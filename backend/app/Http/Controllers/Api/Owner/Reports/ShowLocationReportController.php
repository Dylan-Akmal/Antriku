<?php

namespace App\Http\Controllers\Api\Owner\Reports;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\Reports\ReportBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ShowLocationReportController extends Controller
{
    public function __invoke(Request $request, Location $location, ReportBuilder $reports): JsonResponse
    {
        $location->ensureOwnedBy($request->user());

        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ], [], [
            'from' => 'tanggal awal',
            'to' => 'tanggal akhir',
        ]);

        $to = isset($validated['to']) ? Carbon::parse($validated['to']) : today();
        $from = isset($validated['from']) ? Carbon::parse($validated['from']) : $to->copy()->subDays(6);

        if ($from->gt($to)) {
            throw ValidationException::withMessages([
                'to' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.',
            ]);
        }

        if ($from->diffInDays($to) > 91) {
            throw ValidationException::withMessages([
                'from' => 'Rentang laporan maksimal 92 hari.',
            ]);
        }

        return response()->json($reports->build($location, $from, $to));
    }
}