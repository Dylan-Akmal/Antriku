<?php

namespace App\Services\Queue;

use App\Exceptions\QueueRuleException;
use App\Models\Counter;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QueueCaller
{
    public function __construct(
        private readonly CounterDesk $desk,
        private readonly PriorityPicker $picker,
        private readonly QueueBroadcaster $broadcaster,
        private readonly ReservationDesk $reservations,
    ) {}

    /**
     * Panggil tiket berikutnya untuk loket. Mengembalikan null bila antrean kosong.
     */
    public function callNext(Counter $counter, User $staff): ?Ticket
    {
        $this->desk->ensureHolder($counter, $staff);

        $ticket = DB::transaction(function () use ($counter) {
            // Kunci loket agar klik ganda tidak memanggil dua tiket.
            $counter = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();

            if ($counter->status !== Counter::STATUS_OPEN) {
                throw new QueueRuleException('Loket sedang dijeda. Lanjutkan loket terlebih dahulu.');
            }

            $reservation = $this->reservations->activeFor($counter);

            if ($reservation) {
                $until = substr((string) $reservation->end_time, 0, 5);

                throw new QueueRuleException("Loket sedang dipakai untuk reservasi sampai {$until}.");
            }

            $this->desk->ensureIdle($counter);

            $services = $counter->services()->where('is_active', true)->get();

            if ($services->isEmpty()) {
                return null;
            }

            $today = today()->toDateString();

            // Kunci tiket menunggu agar dua loket tidak memanggil tiket yang sama.
            $waiting = Ticket::query()
                ->whereIn('service_id', $services->pluck('id'))
                ->whereDate('queue_date', $today)
                ->where('status', Ticket::STATUS_WAITING)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($waiting->isEmpty()) {
                return null;
            }

            // Kandidat per layanan menurut selingan prioritas, lalu ambil yang paling lama menunggu.
            $ticket = $waiting->groupBy('service_id')
                ->map(function ($tickets, $serviceId) use ($services, $today) {
                    $service = $services->firstWhere('id', $serviceId);

                    $streak = (int) DB::table('service_daily_counters')
                        ->where('service_id', $serviceId)
                        ->where('queue_date', $today)
                        ->lockForUpdate()
                        ->value('regular_streak');

                    return $this->picker->next($tickets, $streak, (int) $service->priority_interval);
                })
                ->sortBy('id')
                ->first();

            DB::table('service_daily_counters')
                ->where('service_id', $ticket->service_id)
                ->where('queue_date', $today)
                ->update([
                    'regular_streak' => $ticket->is_priority ? 0 : DB::raw('regular_streak + 1'),
                ]);

            $ticket->forceFill([
                'status' => Ticket::STATUS_CALLED,
                'counter_id' => $counter->id,
                'call_count' => 1,
                'first_called_at' => now(),
                'last_called_at' => now(),
            ])->save();

            return $ticket;
        });

        if ($ticket) {
            $this->broadcaster->ticketCalled($ticket);
        }

        return $ticket;
    }

    public function recall(Ticket $ticket, User $staff): Ticket
    {
        $this->guard($ticket, $staff, [Ticket::STATUS_CALLED]);

        $maxRecalls = (int) Service::withTrashed()->find($ticket->service_id)->max_recalls;

        if ($ticket->call_count > $maxRecalls) {
            throw new QueueRuleException(
                "Sudah dipanggil {$ticket->call_count} kali. Tandai tidak hadir bila pelanggan tidak datang."
            );
        }

        $ticket->forceFill([
            'call_count' => $ticket->call_count + 1,
            'last_called_at' => now(),
        ])->save();

        $this->broadcaster->ticketCalled($ticket);

        return $ticket;
    }

    public function start(Ticket $ticket, User $staff): Ticket
    {
        $this->guard($ticket, $staff, [Ticket::STATUS_CALLED]);

        $ticket->forceFill([
            'status' => Ticket::STATUS_SERVING,
            'serving_started_at' => now(),
        ])->save();

        $this->broadcaster->ticketChanged($ticket);

        return $ticket;
    }

    public function finish(Ticket $ticket, User $staff): Ticket
    {
        $this->guard($ticket, $staff, [Ticket::STATUS_SERVING]);

        $ticket->forceFill([
            'status' => Ticket::STATUS_DONE,
            'finished_at' => now(),
        ])->save();

        $this->broadcaster->ticketChanged($ticket);

        return $ticket;
    }

    public function noShow(Ticket $ticket, User $staff): Ticket
    {
        $this->guard($ticket, $staff, [Ticket::STATUS_CALLED]);

        $ticket->forceFill([
            'status' => Ticket::STATUS_NO_SHOW,
            'finished_at' => now(),
        ])->save();

        $this->broadcaster->ticketChanged($ticket);

        return $ticket;
    }

    /**
     * Petugas harus ditugaskan di tempat tiket, status harus sesuai,
     * dan tiket harus berada di loket yang sedang ia pegang.
     */
    private function guard(Ticket $ticket, User $staff, array $allowedStatuses): void
    {
        $assigned = $staff->assignedLocations()->whereKey($ticket->location_id)->exists();
        abort_unless($assigned, 404);

        if (! in_array($ticket->status, $allowedStatuses, true)) {
            throw new QueueRuleException('Status antrean tidak sesuai untuk aksi ini.');
        }

        if (! $ticket->counter || $ticket->counter->current_staff_id != $staff->id) {
            throw new QueueRuleException('Antrean ini bukan di loket Anda.', 403);
        }
    }
}