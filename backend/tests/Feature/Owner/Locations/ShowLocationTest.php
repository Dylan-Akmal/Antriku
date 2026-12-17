<?php

namespace Tests\Feature\Owner\Locations;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_location_with_hours(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->withDefaultHours()->create(['owner_id' => $owner->id]);

        $this->getJson("/api/owner/locations/{$location->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $location->id)
            ->assertJsonCount(7, 'data.hours');
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        $this->getJson("/api/owner/locations/{$other->id}")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_unknown_location_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);

        $this->getJson('/api/owner/locations/9999')->assertNotFound();
    }
}