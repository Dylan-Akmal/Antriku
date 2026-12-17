<?php

namespace Tests\Feature\Owner\Counters;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListCountersTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_counters_with_services_and_status(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $poli = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
        $farmasi = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'B']);
        Counter::factory()->create(['location_id' => $location->id, 'name' => 'Loket 1'])
            ->services()->attach([$poli->id, $farmasi->id]);

        $this->getJson("/api/owner/locations/{$location->id}/counters")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Loket 1')
            ->assertJsonPath('data.0.status', 'closed')
            ->assertJsonPath('data.0.current_staff', null)
            ->assertJsonCount(2, 'data.0.services');
    }

    public function test_current_staff_is_shown_for_open_counter(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $staff = User::factory()->staff()->create(['name' => 'Bima']);
        Counter::factory()->openBy($staff)->create(['location_id' => $location->id]);

        $this->getJson("/api/owner/locations/{$location->id}/counters")
            ->assertOk()
            ->assertJsonPath('data.0.status', 'open')
            ->assertJsonPath('data.0.current_staff.name', 'Bima');
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        $this->getJson("/api/owner/locations/{$other->id}/counters")->assertNotFound();
    }
}