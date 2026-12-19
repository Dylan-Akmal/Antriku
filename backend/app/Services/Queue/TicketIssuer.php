<?php

namespace App\Services\Queue;

use App\Exceptions\QueueRuleException;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TicketIssuer
{
    public function __construct(private readonly QueueBroadcaster $broadcaster) {}

    /**
     * @param  array{user_id?: int, guest_id?: string, guest_name?: string, guest_phone?: ?string}  $holder
     */
    public function issue(
        Location $location,
        Service $service,
        array $holder,
        string $source,
        bool $isPriority = false,
        ?string $priorityReason = null,
    ): Ticket {
        $this->ensureLocationAcceptsTickets($location);
        $this->ensureNoActiveTicket($location, $holder);

        $ticket = DB::transaction(function () use ($location, $service, $holder, $source, $isPriority, $priorityReason) {
            $number = $this->nextNumber($service);

            $ticket = new Ticket;
            $ticket->forceFill(array_merge([
                'location_id' => $location->id,
                'service_id' => $service->id,
                'queue_date' => today()->toDateString(),
                'number' => $number,
                'code' => $service->prefix.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'public_token' => Str::random(32),
                'source' => $source,
                'is_priority' => $isPriority,
                'priority_reason' => $isPriority ? $priorityReason : null,
                'status' => Ticket::STATUS_WAITING,
                'taken_at' => now(),
            ], $holder))->save();

            return $ticket;
        });

        $this->broadcaster->ticketChanged($ticket);

        return $ticket;
    }

    private function ensureLocationAcceptsTickets(Location $location): void
    {
        if ($location->is_paused) {
            throw new QueueRuleException('Tempat ini sedang menjeda antrean.', 409, [
                'pause_reason' => $location->pause_reason,
            ]);
        }

        if (! $location->isOpenAt(now())) {
            throw new QueueRuleException('Tempat ini sedang tutup.');
        }
    }

    private function ensureNoActiveTicket(Location $location, array $holder): void
    {
        // Tiket walk-in tidak punya akun atau ID perangkat, jadi tidak dibatasi.
        if (! isset($holder['user_id']) && ! isset($holder['guest_id'])) {
            return;
        }

        $column = isset($holder['user_id']) ? 'user_id' : 'guest_id';

        $active = Ticket::query()
            ->where('location_id', $location->id)
            ->where($column, $holder[$column])
            ->forToday()
            ->active()
            ->first();

        if ($active) {
            throw new QueueRuleException('Anda masih memiliki antrean aktif di tempat ini.', 409, [
                'ticket' => [
                    'code' => $active->code,
                    'public_token' => $active->public_token,
                ],
            ]);
        }
    }

    /**
     * Ambil nomor berikutnya dengan mengunci baris penghitung harian layanan.
     */
    private function nextNumber(Service $service): int
    {
        $today = today()->toDateString();

        DB::table('service_daily_counters')->insertOrIgnore([
            'service_id' => $service->id,
            'queue_date' => $today,
            'last_number' => 0,
            'regular_streak' => 0,
        ]);

        $row = DB::table('service_daily_counters')
            ->where('service_id', $service->id)
            ->where('queue_date', $today)
            ->lockForUpdate()
            ->first();

        if ($row->last_number >= $service->daily_quota) {
            throw new QueueRuleException('Kuota antrean layanan ini hari ini sudah habis.');
        }

        $number = $row->last_number + 1;

        DB::table('service_daily_counters')
            ->where('service_id', $service->id)
            ->where('queue_date', $today)
            ->update(['last_number' => $number]);

        return $number;
    }
}