<?php

namespace Tests\Feature\Owner\Services;

use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateServiceTest extends TestCase
{
    use RefreshDatabase;

    private function ownLocation(): Location
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);

        return Location::factory()->create(['owner_id' => $owner->id]);
    }

    public function test_service_is_created_with_defaults_and_uppercase_prefix(): void
    {
        $location = $this->ownLocation();

        $this->postJson("/api/owner/locations/{$location->id}/services", [
            'name' => 'Poli Umum',
            'prefix' => 'a',
        ])
            ->assertCreated()
            ->assertJsonPath('data.prefix', 'A')
            ->assertJsonPath('data.daily_quota', 100)
            ->assertJsonPath('data.max_recalls', 3)
            ->assertJsonPath('data.priority_interval', 3)
            ->assertJsonPath('data.notify_before_count', 3)
            ->assertJsonPath('data.notify_before_minutes', 10)
            ->assertJsonPath('data.default_service_minutes', 10)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.counters_count', 0);
    }

    public function test_custom_values_are_stored(): void
    {
        $location = $this->ownLocation();

        $this->postJson("/api/owner/locations/{$location->id}/services", [
            'name' => 'Potong Rambut',
            'prefix' => 'P',
            'daily_quota' => 40,
            'max_recalls' => 2,
            'priority_interval' => 4,
            'notify_before_count' => 5,
            'notify_before_minutes' => 20,
            'default_service_minutes' => 30,
        ])->assertCreated();

        $this->assertDatabaseHas('services', [
            'location_id' => $location->id,
            'prefix' => 'P',
            'daily_quota' => 40,
            'max_recalls' => 2,
            'default_service_minutes' => 30,
        ]);
    }

    public function test_prefix_must_be_unique_within_location(): void
    {
        $location = $this->ownLocation();
        Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);

        $this->postJson("/api/owner/locations/{$location->id}/services", [
            'name' => 'Poli Gigi',
            'prefix' => 'A',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prefix' => 'Prefix A sudah dipakai layanan lain di tempat ini.']);
    }

    public function test_same_prefix_is_allowed_in_another_location(): void
    {
        $location = $this->ownLocation();
        Service::factory()->create(['prefix' => 'A']);

        $this->postJson("/api/owner/locations/{$location->id}/services", [
            'name' => 'Poli Umum',
            'prefix' => 'A',
        ])->assertCreated();
    }

    public function test_prefix_of_soft_deleted_service_cannot_be_reused(): void
    {
        $location = $this->ownLocation();
        Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A'])->delete();

        $this->postJson("/api/owner/locations/{$location->id}/services", [
            'name' => 'Poli Baru',
            'prefix' => 'A',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('prefix');
    }

    public function test_prefix_must_be_a_single_letter(): void
    {
        $location = $this->ownLocation();

        $this->postJson("/api/owner/locations/{$location->id}/services", ['name' => 'X', 'prefix' => 'AB'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prefix' => 'Prefix harus satu huruf A sampai Z.']);

        $this->postJson("/api/owner/locations/{$location->id}/services", ['name' => 'X', 'prefix' => '1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('prefix');
    }

    public function test_numbers_must_be_within_range(): void
    {
        $location = $this->ownLocation();

        $this->postJson("/api/owner/locations/{$location->id}/services", [
            'name' => 'Poli Umum',
            'prefix' => 'A',
            'daily_quota' => 0,
            'max_recalls' => 11,
            'notify_before_minutes' => 121,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['daily_quota', 'max_recalls', 'notify_before_minutes']);
    }

    public function test_name_and_prefix_are_required(): void
    {
        $location = $this->ownLocation();

        $this->postJson("/api/owner/locations/{$location->id}/services", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'prefix']);
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        $this->postJson("/api/owner/locations/{$other->id}/services", [])->assertNotFound();

        $this->assertDatabaseCount('services', 0);
    }
}