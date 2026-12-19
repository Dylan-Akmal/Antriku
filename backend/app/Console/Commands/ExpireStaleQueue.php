<?php

namespace App\Console\Commands;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schedule;

class ExpireStaleQueue extends Command
{
    protected $signature = 'tickets:expire';

    protected $description = 'Tutup antrean, loket, dan reservasi yang tertinggal dari hari sebelumnya.';

    public function handle(): int
    {
        $today = today()->toDateString();

        $tickets = Ticket::query()
            ->whereDate('queue_date', '<', $today)
            ->whereIn('status', Ticket::ACTIVE_STATUSES)
            ->update([
                'status' => Ticket::STATUS_EXPIRED,
                'finished_at' => now(),
            ]);

        $counters = Counter::query()
            ->where('status', '!=', Counter::STATUS_CLOSED)
            ->where('opened_at', '<', today())
            ->update([
                'status' => Counter::STATUS_CLOSED,
                'current_staff_id' => null,
                'opened_at' => null,
            ]);

        $noShows = CounterReservation::query()
            ->whereDate('reserved_date', '<', $today)
            ->where('status', CounterReservation::STATUS_BOOKED)
            ->update(['status' => CounterReservation::STATUS_NO_SHOW]);

        $completed = CounterReservation::query()
            ->whereDate('reserved_date', '<', $today)
            ->where('status', CounterReservation::STATUS_CHECKED_IN)
            ->update(['status' => CounterReservation::STATUS_COMPLETED]);

        $reservations = $noShows + $completed;

        $this->info("{$tickets} tiket kedaluwarsa, {$counters} loket ditutup, {$reservations} reservasi ditutup.");

        return self::SUCCESS;
    }
}

Schedule::command('tickets:expire')->dailyAt('00:05');