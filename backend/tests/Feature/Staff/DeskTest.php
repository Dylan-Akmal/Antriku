<?php

namespace Tests\Feature\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_desk_shows_current_ticket_and_waiting_counts(): void
    {
        $location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $service = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
        $staff = User::factory()->staff()->create();
        $location->staff()->attach($staff->id, ['created_at' => now()]);
        $counter = Counter::factory()->openBy($staff)->create(['location_id' => $location->id]);
        $counter->services()->attach($service->id);

        Ticket::factory()->forService($service)->called($counter)->create();
        Ticket::factory()->forService($service)->create();
        Ticket::factory()->forService($service)->create();

        $this->asUser($staff);

        $this->getJson("/api/staff/counters/{$counter->id}/desk")
            ->assertOk()
            ->assertJsonPath('counter.id', $counter->id)
            ->assertJsonPath('current_ticket.code', 'A001')
            ->assertJsonPath('current_ticket.status', 'called')
            ->assertJsonPath('waiting.0.prefix', 'A')
            ->assertJsonPath('waiting.0.waiting_count', 2);
    }

    public function test_counter_of_unassigned_location_returns_404(): void
    {
        $counter = Counter::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
        ]);

        $this->asUser(User::factory()->staff()->create());

        $this->getJson("/api/staff/counters/{$counter->id}/desk")->assertNotFound();
    }
}