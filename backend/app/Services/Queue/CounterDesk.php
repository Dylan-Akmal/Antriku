<?php

namespace App\Services\Queue;

use App\Exceptions\QueueRuleException;
use App\Models\Counter;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Aturan petugas memegang loket. Dipakai ulang oleh pemanggilan antrean.
 */
class CounterDesk
{
    public function __construct(private readonly QueueBroadcaster $broadcaster) {}

    public function open(Counter $counter, User $staff): Counter
    {
        $this->ensureAssigned($counter, $staff);

        $counter = DB::transaction(function () use ($counter, $staff) {
            $locked = Counter::query()->whereKey($counter->id)->lockForUpdate()->firstOrFail();

            if ($locked->current_staff_id == $staff->id) {
                return $locked;
            }

            if ($locked->current_staff_id !== null) {
                $holder = User::find($locked->current_staff_id)?->name ?? 'petugas lain';

                throw new QueueRuleException("Loket sedang dipakai oleh {$holder}.");
            }

            $other = Counter::query()->where('current_staff_id', $staff->id)->first();

            if ($other) {
                throw new QueueRuleException("Tutup {$other->name} terlebih dahulu sebelum membuka loket lain.");
            }

            $locked->forceFill([
                'status' => Counter::STATUS_OPEN,
                'current_staff_id' => $staff->id,
                'opened_at' => now(),
            ])->save();

            return $locked;
        });

        $this->broadcaster->queueUpdated($counter->location_id);

        return $counter;
    }

    public function pause(Counter $counter, User $staff): Counter
    {
        $this->ensureHolder($counter, $staff);
        $this->ensureIdle($counter);

        $counter->forceFill(['status' => Counter::STATUS_PAUSED])->save();
        $this->broadcaster->queueUpdated($counter->location_id);

        return $counter;
    }

    public function resume(Counter $counter, User $staff): Counter
    {
        $this->ensureHolder($counter, $staff);

        $counter->forceFill(['status' => Counter::STATUS_OPEN])->save();
        $this->broadcaster->queueUpdated($counter->location_id);

        return $counter;
    }

    public function close(Counter $counter, User $staff): Counter
    {
        $this->ensureHolder($counter, $staff);
        $this->ensureIdle($counter);

        $counter->forceFill([
            'status' => Counter::STATUS_CLOSED,
            'current_staff_id' => null,
            'opened_at' => null,
        ])->save();
        $this->broadcaster->queueUpdated($counter->location_id);

        return $counter;
    }

    public function ensureAssigned(Counter $counter, User $staff): void
    {
        $assigned = $staff->assignedLocations()
            ->whereKey($counter->location_id)
            ->exists();

        abort_unless($assigned, 404);
    }

    public function ensureHolder(Counter $counter, User $staff): void
    {
        $this->ensureAssigned($counter, $staff);

        if ($counter->current_staff_id != $staff->id) {
            throw new QueueRuleException('Loket ini tidak sedang Anda pegang.', 403);
        }
    }

    public function ensureIdle(Counter $counter): void
    {
        $active = $counter->tickets()
            ->whereIn('status', [Ticket::STATUS_CALLED, Ticket::STATUS_SERVING])
            ->first();

        if ($active) {
            throw new QueueRuleException("Selesaikan antrean {$active->code} terlebih dahulu.");
        }
    }
}