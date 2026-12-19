<?php

namespace App\Services\Queue;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class EtaCalculator
{
    public function __construct(private readonly PriorityPicker $picker) {}

    public function forTicket(Ticket $ticket): array
    {
        $service = $ticket->service;
        $date = Carbon::parse($ticket->queue_date)->toDateString();

        $nowServing = Ticket::query()
            ->with('counter')
            ->where('service_id', $service->id)
            ->whereDate('queue_date', $date)
            ->whereIn('status', [Ticket::STATUS_CALLED, Ticket::STATUS_SERVING])
            ->orderBy('last_called_at')
            ->get()
            ->map(fn (Ticket $item) => [
                'code' => $item->code,
                'status' => $item->status,
                'counter' => $item->counter?->name,
            ])
            ->values()
            ->all();

        $result = [
            'people_ahead' => null,
            'eta_minutes' => null,
            'estimated_call_at' => null,
            'open_counters' => $this->openCounters($service),
            'now_serving' => $nowServing,
        ];

        if ($ticket->status !== Ticket::STATUS_WAITING) {
            return $result;
        }

        $position = $this->waitingPositions($service, $date)
            ->first(fn (array $item) => $item['ticket']->id == $ticket->id);

        $ahead = $position['ahead'] ?? 0;
        $minutes = $position['minutes'] ?? 0;

        return array_merge($result, [
            'people_ahead' => $ahead,
            'eta_minutes' => $minutes,
            'estimated_call_at' => now()->addMinutes($minutes)->toIso8601String(),
        ]);
    }

    /**
     * Posisi dan perkiraan menit semua tiket menunggu, sesuai urutan panggilan.
     *
     * @return Collection<int, array{ticket: Ticket, ahead: int, minutes: int}>
     */
    public function waitingPositions(Service $service, string $date): Collection
    {
        $openCounters = $this->openCounters($service);
        $average = $this->averageMinutes($service, $date);

        return $this->orderedWaiting($service, $date)
            ->values()
            ->map(fn (Ticket $ticket, int $ahead) => [
                'ticket' => $ticket,
                'ahead' => $ahead,
                'minutes' => (int) ceil($ahead * $average / max($openCounters, 1)),
            ]);
    }

    /**
     * @return Collection<int, Ticket>
     */
    public function orderedWaiting(Service $service, string $date): Collection
    {
        $waiting = Ticket::query()
            ->where('service_id', $service->id)
            ->whereDate('queue_date', $date)
            ->where('status', Ticket::STATUS_WAITING)
            ->get();

        $streak = (int) DB::table('service_daily_counters')
            ->where('service_id', $service->id)
            ->where('queue_date', $date)
            ->value('regular_streak');

        return $this->picker->order($waiting, $streak, (int) $service->priority_interval);
    }

    /**
     * Loket buka yang melayani layanan ini dan tidak sedang dipakai reservasi.
     */
    public function openCounters(Service $service): int
    {
        $time = now()->format('H:i:s');

        return Counter::query()
            ->where('status', Counter::STATUS_OPEN)
            ->whereHas('services', fn ($query) => $query->where('services.id', $service->id))
            ->whereDoesntHave('reservations', fn ($query) => $query
                ->whereDate('reserved_date', today())
                ->whereIn('status', CounterReservation::BLOCKING_STATUSES)
                ->where('start_time', '<=', $time)
                ->where('end_time', '>', $time))
            ->count();
    }

    /**
     * Rata-rata lama layanan dari maksimal 20 tiket selesai hari itu.
     * Bila belum ada 3 data, pakai default_service_minutes milik layanan.
     */
    public function averageMinutes(Service $service, string $date): float
    {
        $durations = Ticket::query()
            ->where('service_id', $service->id)
            ->whereDate('queue_date', $date)
            ->where('status', Ticket::STATUS_DONE)
            ->whereNotNull('serving_started_at')
            ->whereNotNull('finished_at')
            ->latest('finished_at')
            ->limit(20)
            ->get(['serving_started_at', 'finished_at'])
            ->map(fn (Ticket $item) => Carbon::parse($item->serving_started_at)
                ->diffInSeconds(Carbon::parse($item->finished_at)) / 60);

        return $durations->count() >= 3
            ? (float) $durations->avg()
            : (float) $service->default_service_minutes;
    }
}