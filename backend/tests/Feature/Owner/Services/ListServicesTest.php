<?php

namespace Tests\Feature\Owner\Services;

use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListServicesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_sees_services_of_own_location_with_counter_count(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $poli = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A', 'sort_order' => 1]);
        Service::factory()->create(['location_id' => $location->id, 'prefix' => 'B', 'sort_order' => 2]);
        $location->counters()->create(['name' => 'Loket 1'])->services()->attach($poli->id);

        $this->getJson("/api/owner/locations/{$location->id}/services")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.prefix', 'A')
            ->assertJsonPath('data.0.counters_count', 1)
            ->assertJsonPath('data.1.prefix', 'B');
    }

    public function test_soft_deleted_services_are_hidden(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
        Service::factory()->create(['location_id' => $location->id, 'prefix' => 'B'])->delete();

        $this->getJson("/api/owner/locations/{$location->id}/services")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        $this->getJson("/api/owner/locations/{$other->id}/services")->assertNotFound();
    }

    public function test_customer_is_forbidden(): void
    {
        $this->asUser();
        $location = Location::factory()->create();

        $this->getJson("/api/owner/locations/{$location->id}/services")->assertForbidden();
    }
}