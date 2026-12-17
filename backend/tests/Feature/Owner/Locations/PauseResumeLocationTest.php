<?php

namespace Tests\Feature\Owner\Locations;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PauseResumeLocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_pause_with_reason(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);

        $this->postJson("/api/owner/locations/{$location->id}/pause", ['reason' => 'Istirahat siang'])
            ->assertOk()
            ->assertJsonPath('data.is_paused', true)
            ->assertJsonPath('data.pause_reason', 'Istirahat siang');

        $this->assertTrue($location->fresh()->is_paused);
    }

    public function test_owner_can_pause_without_reason(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);

        $this->postJson("/api/owner/locations/{$location->id}/pause")
            ->assertOk()
            ->assertJsonPath('data.is_paused', true)
            ->assertJsonPath('data.pause_reason', null);
    }

    public function test_resume_clears_pause_and_reason(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->paused('Istirahat siang')->create(['owner_id' => $owner->id]);

        $this->postJson("/api/owner/locations/{$location->id}/resume")
            ->assertOk()
            ->assertJsonPath('data.is_paused', false)
            ->assertJsonPath('data.pause_reason', null);
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        $this->postJson("/api/owner/locations/{$other->id}/pause")->assertNotFound();
        $this->postJson("/api/owner/locations/{$other->id}/resume")->assertNotFound();

        $this->assertFalse($other->fresh()->is_paused);
    }
}