<?php

namespace App\Services\Queue;

use App\Models\Ticket;
use Illuminate\Support\Collection;

class PriorityPicker
{
    /**
     * Urutkan tiket menunggu sesuai aturan selingan prioritas.
     * Setelah $interval tiket reguler berturut-turut, satu tiket prioritas mendapat giliran.
     * Bila salah satu antrean kosong, antrean lainnya langsung dipakai.
     *
     * @param  Collection<int, Ticket>  $waiting
     * @return Collection<int, Ticket>
     */
    public function order(Collection $waiting, int $regularStreak, int $interval): Collection
    {
        $priority = $waiting->where('is_priority', true)->sortBy('number')->values();
        $regular = $waiting->where('is_priority', false)->sortBy('number')->values();

        $ordered = collect();
        $p = 0;
        $r = 0;

        while ($p < $priority->count() || $r < $regular->count()) {
            $takePriority = $p < $priority->count()
                && ($r >= $regular->count() || $regularStreak >= $interval);

            if ($takePriority) {
                $ordered->push($priority[$p++]);
                $regularStreak = 0;
            } else {
                $ordered->push($regular[$r++]);
                $regularStreak++;
            }
        }

        return $ordered;
    }

    /**
     * @param  Collection<int, Ticket>  $waiting
     */
    public function next(Collection $waiting, int $regularStreak, int $interval): ?Ticket
    {
        return $this->order($waiting, $regularStreak, $interval)->first();
    }
}