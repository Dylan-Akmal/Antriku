<?php

namespace Tests\Feature\Owner\Services;

use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateServiceTest extends TestCase
{
    use RefreshDatabase;

    private function ownService(array $attributes = []): Service
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);

        return Service::factory()->create(array_merge([
            'location_id' => $location->id,
            'prefix' => 'A',
        ], $attributes));
    }

    public function test_given_fields_are_updated_and_others_kept(): void
    {
        $service = $this->ownService(['daily_quota' => 80]);

        $this->putJson("/api/owner/services/{$service->id}", [
            'name' => 'Poli Umum Pagi',
            'prefix' => 'A',
            'max_recalls' => 2,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Poli Umum Pagi')
            ->assertJsonPath('data.max_recalls', 2)
            ->assertJsonPath('data.daily_quota', 80);
    }

    public function test_prefix_can_change_to_free_letter(): void
    {
        $service = $this->ownService();

        $this->putJson("/api/owner/services/{$service->id}", ['name' => $service->name, 'prefix' => 'c'])
            ->assertOk()
            ->assertJsonPath('data.prefix', 'C');
    }

    public function test_cannot_take_prefix_of_sibling_service(): void
    {
        $service = $this->ownService();
        Service::factory()->create(['location_id' => $service->location_id, 'prefix' => 'B']);

        $this->putJson("/api/owner/services/{$service->id}", ['name' => $service->name, 'prefix' => 'B'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('prefix');
    }

    public function test_service_can_be_deactivated(): void
    {
        $service = $this->ownService();

        $this->putJson("/api/owner/services/{$service->id}", [
            'name' => $service->name,
            'prefix' => 'A',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_service_of_another_owner_returns_404_before_validation(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Service::factory()->create();

        $this->putJson("/api/owner/services/{$other->id}", [])->assertNotFound();
    }
}