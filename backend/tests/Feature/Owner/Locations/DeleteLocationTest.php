<?php

namespace Tests\Feature\Owner\Locations;

use App\Models\CounterReservation;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeleteLocationTest extends TestCase
{
    use RefreshDatabase;

    private function createTicket(Location $location, string $status): Ticket
    {
        $service = $location->services()->create(['name' => 'Poli Umum', 'prefix' => 'A']);

        return $location->tickets()->create([
            'service_id' => $service->id,
            'queue_date' => today(),
            'number' => 1,
            'code' => 'A-001',
            'public_token' => Str::random(32),
            'source' => Ticket::SOURCE_WALK_IN,
            'guest_name' => 'Leeah',
            'status' => $status,
        ]);
    }

    private function createReservation(Location $location, User $owner, $date): CounterReservation
    {
        $counter = $location->counters()->create(['name' => 'Meja 1']);

        return $counter->reservations()->create([
            'created_by' => $owner->id,
            'reserved_date' => $date,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'customer_name' => 'Bima',
        ]);
    }

    public function test_owner_can_delete_location_with_its_hours(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->withDefaultHours()->create(['owner_id' => $owner->id]);

        $this->deleteJson("/api/owner/locations/{$location->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Tempat berhasil dihapus.');

        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
        $this->assertDatabaseCount('location_hours', 0);
    }

    public function test_cannot_delete_location_with_active_ticket(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $this->createTicket($location, Ticket::STATUS_WAITING);

        $this->deleteJson("/api/owner/locations/{$location->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Masih ada antrean atau reservasi aktif.');

        $this->assertDatabaseHas('locations', ['id' => $location->id]);
    }

    public function test_can_delete_location_with_only_finished_tickets(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $this->createTicket($location, Ticket::STATUS_DONE);

        $this->deleteJson("/api/owner/locations/{$location->id}")->assertOk();

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('services', 0);
    }

    public function test_cannot_delete_location_with_upcoming_reservation(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $this->createReservation($location, $owner, today());

        $this->deleteJson("/api/owner/locations/{$location->id}")->assertStatus(409);
    }

    public function test_past_reservation_does_not_block_deletion(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $this->createReservation($location, $owner, today()->subDay());

        $this->deleteJson("/api/owner/locations/{$location->id}")->assertOk();

        $this->assertDatabaseCount('counter_reservations', 0);
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        $this->deleteJson("/api/owner/locations/{$other->id}")->assertNotFound();

        $this->assertDatabaseHas('locations', ['id' => $other->id]);
    }
}