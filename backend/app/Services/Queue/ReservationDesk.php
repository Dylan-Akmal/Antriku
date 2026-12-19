<?php

namespace App\Services\Queue;

use App\Exceptions\QueueRuleException;
use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationDesk
{
    public function __construct(private readonly QueueBroadcaster $broadcaster) {}

    public function create(Location $location, Counter $counter, User $staff, array $data): CounterReservation
    {
        $date = Carbon::parse($data['reserved_date'])->toDateString();
        $start = Carbon::createFromFormat('H:i', $data['start_time'])->format('H:i:s');
        $end = Carbon::createFromFormat('H:i', $data['end_time'])->format('H:i:s');

        $this->ensureWithinOpeningHours($location, $date, $start, $end);

        if ($date === today()->toDateString() && $end <= now()->format('H:i:s')) {
            throw ValidationException::withMessages(['end_time' => 'Jam selesai sudah lewat.']);
        }

        $reservation = DB::transaction(function () use ($counter, $staff, $data, $date, $start, $end) {
            // Kunci loket agar dua reservasi bentrok tidak tersimpan bersamaan.
            Counter::query()->whereKey($counter->id)->lockForUpdate()->first();

            $overlap = CounterReservation::query()
                ->where('counter_id', $counter->id)
                ->whereDate('reserved_date', $date)
                ->whereIn('status', CounterReservation::BLOCKING_STATUSES)
                ->where('start_time', '<', $end)
                ->where('end_time', '>', $start)
                ->exists();

            if ($overlap) {
                throw new QueueRuleException('Loket sudah dipesan pada jam tersebut.');
            }

            $reservation = new CounterReservation;
            $reservation->forceFill([
                'counter_id' => $counter->id,
                'created_by' => $staff->id,
                'reserved_date' => $date,
                'start_time' => $start,
                'end_time' => $end,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => CounterReservation::STATUS_BOOKED,
            ])->save();

            return $reservation;
        });

        $this->broadcaster->queueUpdated($location->id);

        return $reservation;
    }

    public function changeStatus(CounterReservation $reservation, string $action): CounterReservation
    {
        $date = Carbon::parse($reservation->reserved_date)->toDateString();
        $today = today()->toDateString();

        $changes = match ($action) {
            'check-in' => $this->checkIn($reservation, $date, $today),
            'complete' => $this->requireStatus($reservation, [CounterReservation::STATUS_CHECKED_IN])
                ?? ['status' => CounterReservation::STATUS_COMPLETED],
            'cancel' => $this->requireStatus($reservation, CounterReservation::BLOCKING_STATUSES)
                ?? ['status' => CounterReservation::STATUS_CANCELLED],
            'no-show' => $this->noShow($reservation, $date, $today),
        };

        $reservation->forceFill($changes)->save();

        $this->broadcaster->queueUpdated($reservation->counter->location_id);

        return $reservation;
    }

    /**
     * Reservasi yang sedang mengunci loket pada saat tertentu (bawaan: sekarang).
     */
    public function activeFor(Counter $counter, ?CarbonInterface $moment = null): ?CounterReservation
    {
        $moment ??= now();
        $time = $moment->format('H:i:s');

        return CounterReservation::query()
            ->where('counter_id', $counter->id)
            ->whereDate('reserved_date', $moment->toDateString())
            ->whereIn('status', CounterReservation::BLOCKING_STATUSES)
            ->where('start_time', '<=', $time)
            ->where('end_time', '>', $time)
            ->orderBy('start_time')
            ->first();
    }

    private function checkIn(CounterReservation $reservation, string $date, string $today): array
    {
        $this->requireStatus($reservation, [CounterReservation::STATUS_BOOKED]);

        if ($date !== $today) {
            throw new QueueRuleException('Check-in hanya bisa dilakukan pada hari reservasi.');
        }

        return ['status' => CounterReservation::STATUS_CHECKED_IN, 'checked_in_at' => now()];
    }

    private function noShow(CounterReservation $reservation, string $date, string $today): array
    {
        $this->requireStatus($reservation, [CounterReservation::STATUS_BOOKED]);

        $started = $date < $today
            || ($date === $today && now()->format('H:i:s') >= (string) $reservation->start_time);

        if (! $started) {
            throw new QueueRuleException('Jam mulai reservasi belum lewat.');
        }

        return ['status' => CounterReservation::STATUS_NO_SHOW];
    }

    private function requireStatus(CounterReservation $reservation, array $allowed): null
    {
        if (! in_array($reservation->status, $allowed, true)) {
            throw new QueueRuleException('Status reservasi tidak sesuai untuk aksi ini.');
        }

        return null;
    }

    private function ensureWithinOpeningHours(Location $location, string $date, string $start, string $end): void
    {
        $hour = $location->hours()
            ->where('day_of_week', Carbon::parse($date)->dayOfWeekIso)
            ->first();

        if (! $hour || $hour->is_closed || ! $hour->open_time || ! $hour->close_time) {
            throw ValidationException::withMessages(['reserved_date' => 'Tempat tutup pada tanggal tersebut.']);
        }

        if ($start < $hour->open_time || $end > $hour->close_time) {
            $open = substr((string) $hour->open_time, 0, 5);
            $close = substr((string) $hour->close_time, 0, 5);

            throw ValidationException::withMessages([
                'start_time' => "Reservasi harus di dalam jam buka ({$open}–{$close}).",
            ]);
        }
    }
}