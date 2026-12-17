<?php

namespace Tests\Feature\Owner\Locations;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateLocationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Klinik Sehat Dayeuhkolot',
            'category' => 'clinic',
            'address' => 'Jl. Telekomunikasi No. 1, Dayeuhkolot',
            'city' => 'Kabupaten Bandung',
            'unit_label' => 'Ruang',
        ], $overrides);
    }

    public function test_owner_can_update_location(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);

        $this->putJson("/api/owner/locations/{$location->id}", $this->payload())
            ->assertOk()
            ->assertJsonPath('data.city', 'Kabupaten Bandung')
            ->assertJsonPath('data.unit_label', 'Ruang');

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'address' => 'Jl. Telekomunikasi No. 1, Dayeuhkolot',
        ]);
    }

    public function test_slug_stays_the_same_after_rename(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $originalSlug = $location->slug;

        $this->putJson("/api/owner/locations/{$location->id}", $this->payload(['name' => 'Nama Baru Sekali']))
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru Sekali')
            ->assertJsonPath('data.slug', $originalSlug);
    }

    public function test_location_of_another_owner_returns_404_before_validation(): void
    {
        $this->asUser(null, User::ROLE_OWNER);
        $other = Location::factory()->create();

        // Body kosong sengaja dikirim: harus 404, bukan 422.
        $this->putJson("/api/owner/locations/{$other->id}", [])->assertNotFound();
    }

    public function test_validation_errors_are_returned(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);

        $this->putJson("/api/owner/locations/{$location->id}", ['category' => 'hotel'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category', 'address', 'city']);
    }

    public function test_empty_unit_label_resets_to_loket(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id, 'unit_label' => 'Kursi']);

        $this->putJson("/api/owner/locations/{$location->id}", $this->payload(['unit_label' => '']))
            ->assertOk()
            ->assertJsonPath('data.unit_label', 'Loket');
    }
}