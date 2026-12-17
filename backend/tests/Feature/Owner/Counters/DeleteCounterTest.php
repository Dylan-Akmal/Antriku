<?php

namespace Tests\Feature\Owner\Counters;

use App\Models\Counter;
use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeleteCounterTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Location $location;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->asUser(null, User::ROLE_OWNER);
        $this->location = Location::factory()->create(['owner_id' => $this->owner->id]);
        $this->service = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'A']);
    }

    private function counter(array $attributes = []): Counter
    {
        $counter = Counter::factory()->create(array_merge(['location_id' => $this->location->id], $attributes));
        $counter->services()->attach($this->service->id);

        return $counter;
    }

    private function ticketAt(Counter $counter, string $status): Ticket
    {
        return Ticket::create([
            'location_id' => $this->location->id,
            'service_id' => $this->service->id,
            'queue_date' => today(),
            'number' => 1,
            'code' => 'A-001',
            'public_token' => Str::random(32),
            'source' => Ticket::SOURCE_WALK_IN,
            'guest_name' => 'Leeah',
            'status' => $status,
            'counter_id' => $counter->id,
        ]);
    }

    private function reservationAt(Counter $counter, $date, string $status = CounterReservation::STATUS_BOOKED): void
    {
        $counter->reservations()->create([
            'created_by' => $this->owner->id,
            'reserved_date' => $date,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'customer_name' => 'Bima',
            'status' => $status,
        ]);
    }

    public function test_closed_counter_is_deleted_and_links_removed(): void
    {
        $counter = $this->counter();

        $this->deleteJson("/api/owner/counters/{$counter->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Loket berhasil dihapus.');

        $this->assertDatabaseMissing('counters', ['id' => $counter->id]);
        $this->assertDatabaseCount('counter_service', 0);
        $this->assertDatabaseHas('services', ['id' => $this->service->id]);
    }

    public function test_open_counter_cannot_be_deleted(): void
    {
        $staff = User::factory()->staff()->create();
        $counter = Counter::factory()->openBy($staff)->create(['location_id' => $this->location->id]);

        $this->deleteJson("/api/owner/counters/{$counter->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Tutup loket terlebih dahulu sebelum menghapus.');
    }

    public function test_counter_with_active_ticket_cannot_be_deleted(): void
    {
        $counter = $this->counter();
        $this->ticketAt($counter, Ticket::STATUS_CALLED);

        $this->deleteJson("/api/owner/counters/{$counter->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Loket masih memiliki antrean aktif.');
    }

    public function test_counter_with_upcoming_reservation_cannot_be_deleted(): void
    {
        $counter = $this->counter();
        $this->reservationAt($counter, today()->addDay());

        $this->deleteJson("/api/owner/counters/{$counter->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Loket masih memiliki reservasi mendatang.');
    }

    public function test_cancelled_or_past_reservations_do_not_block_deletion(): void
    {
        $counter = $this->counter();
        $this->reservationAt($counter, today(), CounterReservation::STATUS_CANCELLED);
        $this->reservationAt($counter, today()->subDay());

        $this->deleteJson("/api/owner/counters/{$counter->id}")->assertOk();

        $this->assertDatabaseCount('counter_reservations', 0);
    }

    public function test_finished_tickets_are_kept_without_counter(): void
    {
        $counter = $this->counter();
        $ticket = $this->ticketAt($counter, Ticket::STATUS_DONE);

        $this->deleteJson("/api/owner/counters/{$counter->id}")->assertOk();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'counter_id' => null]);
    }

    public function test_counter_of_another_owner_returns_404(): void
    {
        $other = Counter::factory()->create();

        $this->deleteJson("/api/owner/counters/{$other->id}")->assertNotFound();

        $this->assertDatabaseHas('counters', ['id' => $other->id]);
    }
}