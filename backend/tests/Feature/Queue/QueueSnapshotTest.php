<?php

namespace Tests\Feature\Queue;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class QueueSnapshotTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;
    private Service $general;
    private Service $lab;
    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        // Senin pukul 10.00, supaya tanggal tidak bergeser di tengah tes.
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $this->location = Location::factory()->create(['slug' => 'klinik-demo']);

        $this->general = Service::factory()->create([
            'location_id' => $this->location->id,
            'name' => 'Poli Umum',
            'prefix' => 'A',
            'sort_order' => 1,
        ]);

        $this->lab = Service::factory()->create([
            'location_id' => $this->location->id,
            'name' => 'Laboratorium',
            'prefix' => 'B',
            'sort_order' => 2,
        ]);

        $this->counter = Counter::factory()->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 1',
            'status' => Counter::STATUS_OPEN,
        ]);
        $this->counter->services()->attach([$this->general->id, $this->lab->id]);
    }

    private function snapshot(string $slug = 'klinik-demo')
    {
        return $this->getJson("/api/locations/{$slug}/queue");
    }

    public function test_snapshot_shows_waiting_counts_and_now_serving(): void
    {
        Ticket::factory()->forService($this->general)->called($this->counter)->create(); // A001
        Ticket::factory()->forService($this->general)->create(); // A002
        Ticket::factory()->forService($this->general)->create(); // A003
        Ticket::factory()->forService($this->lab)->create(); // B001
        Ticket::factory()->forService($this->general)->create(['queue_date' => '2026-12-13']); // kemarin

        $this->snapshot()
            ->assertOk()
            ->assertJsonPath('location.slug', 'klinik-demo')
            ->assertJsonPath('services.0.prefix', 'A')
            ->assertJsonPath('services.0.waiting_count', 2)
            ->assertJsonPath('services.0.now_serving.0.code', 'A001')
            ->assertJsonPath('services.0.now_serving.0.counter', 'Loket 1')
            ->assertJsonPath('services.1.prefix', 'B')
            ->assertJsonPath('services.1.waiting_count', 1)
            ->assertJsonPath('counters.0.name', 'Loket 1')
            ->assertJsonPath('counters.0.current_ticket.code', 'A001')
            ->assertJsonPath('counters.0.is_reserved', false);
    }

    public function test_inactive_service_is_hidden_and_private_data_is_not_exposed(): void
    {
        $this->lab->update(['is_active' => false]);

        $ticket = Ticket::factory()->forService($this->general)->create([
            'guest_name' => 'Tamu Rahasia',
            'guest_phone' => '081234567890',
        ]);

        $response = $this->snapshot()
            ->assertOk()
            ->assertJsonCount(1, 'services');

        $content = $response->getContent();
        $this->assertStringNotContainsString($ticket->public_token, $content);
        $this->assertStringNotContainsString('Tamu Rahasia', $content);
        $this->assertStringNotContainsString('081234567890', $content);
    }

    public function test_recent_calls_are_newest_first_and_limited(): void
    {
        foreach (range(1, 6) as $i) {
            Ticket::factory()
                ->forService($this->general)
                ->done(5, $this->counter)
                ->create(['last_called_at' => now()->subMinutes(60 - $i)]);
        }

        $this->snapshot()
            ->assertOk()
            ->assertJsonCount(5, 'recent_calls')
            ->assertJsonPath('recent_calls.0.code', 'A006')
            ->assertJsonPath('recent_calls.0.counter', 'Loket 1')
            ->assertJsonPath('recent_calls.0.service', 'Poli Umum')
            ->assertJsonPath('recent_calls.0.status', 'done')
            ->assertJsonPath('recent_calls.4.code', 'A002');
    }

    public function test_reserved_counter_is_flagged(): void
    {
        $staff = User::factory()->create(['role' => User::ROLE_STAFF]);

        CounterReservation::create([
            'counter_id' => $this->counter->id,
            'created_by' => $staff->id,
            'reserved_date' => '2026-12-14',
            'start_time' => '09:30:00',
            'end_time' => '10:30:00',
            'customer_name' => 'Pak Budi',
        ]);

        $response = $this->snapshot()
            ->assertOk()
            ->assertJsonPath('counters.0.is_reserved', true);

        $this->assertStringNotContainsString('Pak Budi', $response->getContent());
    }

    public function test_paused_location_is_not_open(): void
    {
        $this->location->update(['is_paused' => true, 'pause_reason' => 'Istirahat siang']);

        $this->snapshot()
            ->assertOk()
            ->assertJsonPath('location.is_open', false)
            ->assertJsonPath('location.is_paused', true)
            ->assertJsonPath('location.pause_reason', 'Istirahat siang');
    }

    public function test_unknown_location_returns_404(): void
    {
        $this->snapshot('tidak-ada')->assertNotFound();
    }
}