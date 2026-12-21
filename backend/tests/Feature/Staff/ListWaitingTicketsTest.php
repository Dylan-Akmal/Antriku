<?php

namespace Tests\Feature\Staff;

use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ListWaitingTicketsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_sees_todays_waiting_tickets_in_queue_order(): void
    {
        [$staff, $location, $service] = $this->assignedStaff();

        $first = $this->ticket($location, $service, 1);
        $this->ticket($location, $service, 2, ['is_priority' => true, 'priority_reason' => 'elderly']);
        $this->ticket($location, $service, 3, ['status' => Ticket::STATUS_CALLED]);
        $this->ticket($location, $service, 4, ['queue_date' => today()->subDay()]);

        Sanctum::actingAs($staff);

        $this->getJson("/api/staff/locations/{$location->id}/waiting")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.guest_name', 'Tamu 1')
            ->assertJsonPath('data.1.is_priority', true)
            ->assertJsonPath('data.1.priority_reason', 'elderly')
            ->assertJsonPath('data.1.service.id', $service->id);
    }

    public function test_staff_from_another_location_gets_not_found(): void
    {
        [, $location] = $this->assignedStaff();
        $stranger = User::factory()->create(['role' => 'staff']);

        Sanctum::actingAs($stranger);

        $this->getJson("/api/staff/locations/{$location->id}/waiting")->assertNotFound();
    }

    public function test_guest_cannot_see_the_list(): void
    {
        [, $location] = $this->assignedStaff();

        $this->getJson("/api/staff/locations/{$location->id}/waiting")->assertUnauthorized();
    }

    private function assignedStaff(): array
    {
        $location = Location::factory()->create();
        $service = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
        $staff = User::factory()->create(['role' => 'staff']);
        $staff->assignedLocations()->attach($location->id);

        return [$staff, $location, $service];
    }

    private function ticket(Location $location, Service $service, int $number, array $overrides = []): Ticket
    {
        return Ticket::factory()->create(array_merge([
            'location_id' => $location->id,
            'service_id' => $service->id,
            'queue_date' => today(),
            'number' => $number,
            'code' => sprintf('A%03d', $number),
            'guest_name' => "Tamu {$number}",
            'status' => Ticket::STATUS_WAITING,
            'is_priority' => false,
            'priority_reason' => null,
        ], $overrides));
    }
}