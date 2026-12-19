<?php

namespace Tests\Feature\Owner\Reports;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LocationReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Location $location;

    private Service $poli;

    private Service $farmasi;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-14 18:00:00')); // Senin sore

        $this->owner = User::factory()->owner()->create();
        $this->location = Location::factory()->create(['owner_id' => $this->owner->id]);
        $this->poli = Service::factory()->create(['location_id' => $this->location->id, 'name' => 'Poli Umum', 'prefix' => 'A', 'sort_order' => 1]);
        $this->farmasi = Service::factory()->create(['location_id' => $this->location->id, 'name' => 'Farmasi', 'prefix' => 'B', 'sort_order' => 2]);
        $this->counter = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 1']);

        $this->asUser($this->owner);
    }

    /**
     * Buat tiket dengan waktu yang pasti: [ambil, dipanggil, mulai dilayani, selesai].
     */
    private function ticket(Service $service, string $date, string $status, array $times, array $extra = []): Ticket
    {
        [$taken, $called, $serving, $finished] = array_pad($times, 4, null);
        $at = fn (?string $time) => $time ? "{$date} {$time}:00" : null;

        return Ticket::factory()->forService($service)->create(array_merge([
            'queue_date' => $date,
            'status' => $status,
            'counter_id' => $called ? $this->counter->id : null,
            'taken_at' => $at($taken),
            'first_called_at' => $at($called),
            'last_called_at' => $at($called),
            'serving_started_at' => $at($serving),
            'finished_at' => $at($finished),
        ], $extra));
    }

    private function seedTickets(): void
    {
        // Senin 14 Desember
        $this->ticket($this->poli, '2026-12-14', 'done', ['09:00', '09:10', '09:12', '09:22'], [
            'rating' => 5, 'rating_comment' => 'Cepat', 'rated_at' => '2026-12-14 10:00:00',
        ]);
        $this->ticket($this->poli, '2026-12-14', 'done', ['09:30', '09:50', '09:50', '10:00'], [
            'rating' => 3, 'rated_at' => '2026-12-14 11:00:00',
        ]);
        $this->ticket($this->poli, '2026-12-14', 'no_show', ['10:00', '10:20']);
        $this->ticket($this->farmasi, '2026-12-14', 'cancelled', ['09:05']);

        // Minggu lalu dan di luar rentang bawaan
        $this->ticket($this->poli, '2026-12-13', 'done', ['10:15', '10:25', '10:25', '10:35']);
        $this->ticket($this->poli, '2026-12-01', 'done', ['10:00', '10:05', '10:05', '10:15']);
    }

    public function test_default_report_covers_last_seven_days(): void
    {
        $this->seedTickets();

        $this->getJson("/api/owner/locations/{$this->location->id}/report")
            ->assertOk()
            ->assertJsonPath('period.from', '2026-12-08')
            ->assertJsonPath('period.to', '2026-12-14')
            ->assertJsonPath('summary.total', 5)
            ->assertJsonPath('summary.done', 3)
            ->assertJsonPath('summary.no_show', 1)
            ->assertJsonPath('summary.cancelled', 1)
            ->assertJsonPath('summary.avg_wait_minutes', 15)
            ->assertJsonPath('summary.avg_service_minutes', 10)
            ->assertJsonPath('summary.no_show_rate', 25)
            ->assertJsonPath('summary.rating_avg', 4)
            ->assertJsonPath('summary.rating_count', 2)
            ->assertJsonCount(7, 'daily')
            ->assertJsonPath('daily.5.date', '2026-12-13')
            ->assertJsonPath('daily.5.total', 1)
            ->assertJsonPath('daily.6.total', 4)
            ->assertJsonPath('daily.6.done', 2)
            ->assertJsonPath('daily.6.no_show', 1);
    }

    public function test_breakdowns_by_service_counter_hour_and_reviews(): void
    {
        $this->seedTickets();

        $this->getJson("/api/owner/locations/{$this->location->id}/report")
            ->assertJsonPath('by_service.0.prefix', 'A')
            ->assertJsonPath('by_service.0.total', 4)
            ->assertJsonPath('by_service.0.done', 3)
            ->assertJsonPath('by_service.1.prefix', 'B')
            ->assertJsonPath('by_service.1.total', 1)
            ->assertJsonPath('by_service.1.done', 0)
            ->assertJsonPath('by_counter.0.name', 'Loket 1')
            ->assertJsonPath('by_counter.0.served', 3)
            ->assertJsonPath('by_counter.0.no_show', 1)
            ->assertJsonPath('busiest_hours.0.hour', 9)
            ->assertJsonPath('busiest_hours.0.total', 3)
            ->assertJsonPath('busiest_hours.1.hour', 10)
            ->assertJsonPath('busiest_hours.1.total', 2)
            ->assertJsonPath('peak_hour', 9)
            ->assertJsonCount(2, 'recent_reviews')
            ->assertJsonPath('recent_reviews.0.rating', 3)
            ->assertJsonPath('recent_reviews.1.comment', 'Cepat');
    }

    public function test_custom_range_is_used(): void
    {
        $this->seedTickets();

        $this->getJson("/api/owner/locations/{$this->location->id}/report?from=2026-12-01&to=2026-12-01")
            ->assertOk()
            ->assertJsonPath('summary.total', 1)
            ->assertJsonCount(1, 'daily');
    }

    public function test_invalid_ranges_are_rejected(): void
    {
        $url = "/api/owner/locations/{$this->location->id}/report";

        $this->getJson("{$url}?from=2026-12-14&to=2026-12-01")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.']);

        $this->getJson("{$url}?from=2026-09-01&to=2026-12-14")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from' => 'Rentang laporan maksimal 92 hari.']);

        $this->getJson("{$url}?from=14-12-2026")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['from']);
    }

    public function test_empty_period_returns_zeros_and_nulls(): void
    {
        $this->getJson("/api/owner/locations/{$this->location->id}/report")
            ->assertOk()
            ->assertJsonPath('summary.total', 0)
            ->assertJsonPath('summary.avg_wait_minutes', null)
            ->assertJsonPath('summary.no_show_rate', null)
            ->assertJsonPath('summary.rating_avg', null)
            ->assertJsonPath('peak_hour', null)
            ->assertJsonCount(7, 'daily')
            ->assertJsonPath('daily.0.total', 0);
    }

    public function test_only_owner_can_open_report(): void
    {
        $this->asUser(User::factory()->owner()->create());
        $this->getJson("/api/owner/locations/{$this->location->id}/report")->assertNotFound();

        $this->asUser(User::factory()->staff()->create());
        $this->getJson("/api/owner/locations/{$this->location->id}/report")->assertForbidden();
    }
}