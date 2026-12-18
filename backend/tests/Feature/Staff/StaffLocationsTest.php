<?php

namespace Tests\Feature\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffLocationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_sees_assigned_locations_with_counters(): void
    {
        $owner = User::factory()->owner()->create();
        $location = Location::factory()->create(['owner_id' => $owner->id, 'name' => 'Klinik Sehat']);
        Location::factory()->create(['owner_id' => $owner->id, 'name' => 'Klinik Lain']);
        Counter::factory()->create(['location_id' => $location->id, 'name' => 'Loket 2']);
        Counter::factory()->create(['location_id' => $location->id, 'name' => 'Loket 1']);

        $staff = User::factory()->staff()->create();
        $location->staff()->attach($staff->id, ['created_at' => now()]);

        $this->asUser($staff);

        $this->getJson('/api/staff/locations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Klinik Sehat')
            ->assertJsonCount(2, 'data.0.counters')
            ->assertJsonPath('data.0.counters.0.name', 'Loket 1')
            ->assertJsonPath('data.0.counters.0.status', 'closed');
    }

    public function test_owner_cannot_open_staff_area(): void
    {
        $this->asUser(User::factory()->owner()->create());

        $this->getJson('/api/staff/locations')->assertForbidden();
    }
}