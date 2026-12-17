<?php

namespace Tests\Feature\Owner\Services;

use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeleteServiceTest extends TestCase
{
    use RefreshDatabase;

    private function ownService(): Service
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);

        return Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
    }

    private function createTicket(Service $service, string $status): Ticket
    {
        return Ticket::create([
            'location_id' => $service->location_id,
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

    public function test_service_without_tickets_is_deleted_permanently(): void
    {
        $service = $this->ownService();

        $this->deleteJson("/api/owner/services/{$service->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Layanan berhasil dihapus.');

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    public function test_counter_links_are_removed(): void
    {
        $service = $this->ownService();
        $counter = $service->location->counters()->create(['name' => 'Loket 1']);
        $counter->services()->attach($service->id);

        $this->deleteJson("/api/owner/services/{$service->id}")->assertOk();

        $this->assertDatabaseCount('counter_service', 0);
        $this->assertDatabaseHas('counters', ['id' => $counter->id]);
    }

    public function test_service_with_active_ticket_cannot_be_deleted(): void
    {
        $service = $this->ownService();
        $this->createTicket($service, Ticket::STATUS_WAITING);

        $this->deleteJson("/api/owner/services/{$service->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Layanan masih memiliki antrean aktif.');

        $this->assertNotSoftDeleted('services', ['id' => $service->id]);
    }

    public function test_service_with_history_is_soft_deleted_and_deactivated(): void
    {
        $service = $this->ownService();
        $ticket = $this->createTicket($service, Ticket::STATUS_DONE);

        $this->deleteJson("/api/owner/services/{$service->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Layanan dinonaktifkan karena memiliki riwayat antrean.');

        $this->assertSoftDeleted('services', ['id' => $service->id, 'is_active' => false]);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id]);
    }

    public function test_deleted_service_can_no_longer_be_updated(): void
    {
        $service = $this->ownService();
        $this->createTicket($service, Ticket::STATUS_DONE);
        $this->deleteJson("/api/owner/services/{$service->id}")->assertOk();

        $this->putJson("/api/owner/services/{$service->id}", ['name' => 'X', 'prefix' => 'A'])
            ->assertNotFound();
    }

    public function test_service_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Service::factory()->create();

        $this->deleteJson("/api/owner/services/{$other->id}")->assertNotFound();

        $this->assertDatabaseHas('services', ['id' => $other->id]);
    }
}