<?php

namespace App\Services\Reports;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportBuilder
{
    public function build(Location $location, CarbonInterface $from, CarbonInterface $to): array
    {
        $tickets = Ticket::query()
            ->where('location_id', $location->id)
            ->whereBetween('queue_date', [$from->toDateString(), $to->toDateString()])
            ->get([
                'id', 'code', 'service_id', 'counter_id', 'queue_date', 'status',
                'taken_at', 'first_called_at', 'serving_started_at', 'finished_at',
                'rating', 'rating_comment', 'rated_at',
            ]);

        $byHour = $tickets
            ->groupBy(fn (Ticket $ticket) => Carbon::parse($ticket->taken_at)->hour)
            ->map(fn (Collection $group, int $hour) => ['hour' => $hour, 'total' => $group->count()])
            ->sortKeys()
            ->values();

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'summary' => $this->summarize($tickets),
            'daily' => $this->daily($tickets, $from, $to),
            'by_service' => $this->byService($location, $tickets),
            'by_counter' => $this->byCounter($location, $tickets),
            'busiest_hours' => $byHour->all(),
            'peak_hour' => $byHour->sortByDesc('total')->first()['hour'] ?? null,
            'recent_reviews' => $this->recentReviews($tickets),
        ];
    }

    private function summarize(Collection $tickets): array
    {
        $done = $tickets->where('status', Ticket::STATUS_DONE)->count();
        $noShow = $tickets->where('status', Ticket::STATUS_NO_SHOW)->count();
        $rated = $tickets->whereNotNull('rating');

        return [
            'total' => $tickets->count(),
            'done' => $done,
            'no_show' => $noShow,
            'cancelled' => $tickets->where('status', Ticket::STATUS_CANCELLED)->count(),
            'expired' => $tickets->where('status', Ticket::STATUS_EXPIRED)->count(),
            'avg_wait_minutes' => $this->average($tickets->map(
                fn (Ticket $ticket) => $this->minutesBetween($ticket->taken_at, $ticket->first_called_at)
            )),
            'avg_service_minutes' => $this->average(
                $tickets->where('status', Ticket::STATUS_DONE)->map(
                    fn (Ticket $ticket) => $this->minutesBetween($ticket->serving_started_at, $ticket->finished_at)
                )
            ),
            // Persentase tidak hadir dari tiket yang sempat dipanggil sampai akhir.
            'no_show_rate' => ($done + $noShow) > 0 ? round($noShow / ($done + $noShow) * 100, 1) : null,
            'rating_avg' => $this->average($rated->pluck('rating'), 2),
            'rating_count' => $rated->count(),
        ];
    }

    private function daily(Collection $tickets, CarbonInterface $from, CarbonInterface $to): array
    {
        $grouped = $tickets->groupBy(fn (Ticket $ticket) => Carbon::parse($ticket->queue_date)->toDateString());

        return collect(CarbonPeriod::create($from->toDateString(), $to->toDateString()))
            ->map(function (CarbonInterface $date) use ($grouped) {
                $day = $grouped->get($date->toDateString(), collect());

                return [
                    'date' => $date->toDateString(),
                    'total' => $day->count(),
                    'done' => $day->where('status', Ticket::STATUS_DONE)->count(),
                    'no_show' => $day->where('status', Ticket::STATUS_NO_SHOW)->count(),
                ];
            })
            ->values()
            ->all();
    }

    private function byService(Location $location, Collection $tickets): array
    {
        $grouped = $tickets->groupBy('service_id');

        return Service::withTrashed()
            ->where('location_id', $location->id)
            ->orderBy('sort_order')
            ->orderBy('prefix')
            ->get()
            ->filter(fn (Service $service) => $grouped->has($service->id) || ($service->is_active && ! $service->trashed()))
            ->map(function (Service $service) use ($grouped) {
                $summary = $this->summarize($grouped->get($service->id, collect()));

                return [
                    'service_id' => $service->id,
                    'name' => $service->name,
                    'prefix' => $service->prefix,
                    'total' => $summary['total'],
                    'done' => $summary['done'],
                    'no_show' => $summary['no_show'],
                    'avg_wait_minutes' => $summary['avg_wait_minutes'],
                    'avg_service_minutes' => $summary['avg_service_minutes'],
                    'rating_avg' => $summary['rating_avg'],
                ];
            })
            ->values()
            ->all();
    }

    private function byCounter(Location $location, Collection $tickets): array
    {
        $grouped = $tickets->whereNotNull('counter_id')->groupBy('counter_id');

        return Counter::query()
            ->where('location_id', $location->id)
            ->orderBy('name')
            ->get()
            ->map(function (Counter $counter) use ($grouped) {
                $served = $grouped->get($counter->id, collect());

                return [
                    'counter_id' => $counter->id,
                    'name' => $counter->name,
                    'served' => $served->where('status', Ticket::STATUS_DONE)->count(),
                    'no_show' => $served->where('status', Ticket::STATUS_NO_SHOW)->count(),
                    'avg_service_minutes' => $this->average(
                        $served->where('status', Ticket::STATUS_DONE)->map(
                            fn (Ticket $ticket) => $this->minutesBetween($ticket->serving_started_at, $ticket->finished_at)
                        )
                    ),
                ];
            })
            ->values()
            ->all();
    }

    private function recentReviews(Collection $tickets): array
    {
        return $tickets
            ->whereNotNull('rated_at')
            ->sortByDesc(fn (Ticket $ticket) => Carbon::parse($ticket->rated_at)->timestamp)
            ->take(5)
            ->map(fn (Ticket $ticket) => [
                'code' => $ticket->code,
                'rating' => (int) $ticket->rating,
                'comment' => $ticket->rating_comment,
                'rated_at' => Carbon::parse($ticket->rated_at)->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    private function minutesBetween($start, $end): ?float
    {
        if (! $start || ! $end) {
            return null;
        }

        return Carbon::parse($start)->diffInSeconds(Carbon::parse($end)) / 60;
    }

    private function average(Collection $values, int $precision = 1): ?float
    {
        $values = $values->reject(fn ($value) => $value === null);

        return $values->isEmpty() ? null : round((float) $values->avg(), $precision);
    }
}