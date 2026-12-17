<?php

namespace Tests\Feature\Owner\Locations;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateLocationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Klinik Sehat Bojongsoang',
            'category' => 'clinic',
            'address' => 'Jl. Telekomunikasi No. 1',
            'city' => 'Bandung',
            'unit_label' => 'Loket',
        ], $overrides);
    }

    public function test_owner_can_create_location(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);

        $this->postJson('/api/owner/locations', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'klinik-sehat-bojongsoang')
            ->assertJsonPath('data.is_paused', false)
            ->assertJsonPath('data.services_count', 0)
            ->assertJsonPath('data.counters_count', 0);

        $this->assertDatabaseHas('locations', [
            'owner_id' => $owner->id,
            'name' => 'Klinik Sehat Bojongsoang',
        ]);
    }

    public function test_default_opening_hours_are_created(): void
    {
        $this->asUser(null, User::ROLE_OWNER);

        $this->postJson('/api/owner/locations', $this->payload())
            ->assertCreated()
            ->assertJsonCount(7, 'data.hours')
            ->assertJsonPath('data.hours.0.day_name', 'Senin')
            ->assertJsonPath('data.hours.0.open_time', '08:00')
            ->assertJsonPath('data.hours.0.close_time', '17:00')
            ->assertJsonPath('data.hours.6.day_name', 'Minggu')
            ->assertJsonPath('data.hours.6.is_closed', true)
            ->assertJsonPath('data.hours.6.open_time', null);

        $this->assertDatabaseCount('location_hours', 7);
    }

    public function test_slug_is_made_unique(): void
    {
        $this->asUser(null, User::ROLE_OWNER);

        $this->postJson('/api/owner/locations', $this->payload())->assertCreated();

        $this->postJson('/api/owner/locations', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.slug', 'klinik-sehat-bojongsoang-2');
    }

    public function test_empty_unit_label_defaults_to_loket(): void
    {
        $this->asUser(null, User::ROLE_OWNER);

        $this->postJson('/api/owner/locations', $this->payload(['unit_label' => '']))
            ->assertCreated()
            ->assertJsonPath('data.unit_label', 'Loket');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->asUser(null, User::ROLE_OWNER);

        $this->postJson('/api/owner/locations', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'category', 'address', 'city']);
    }

    public function test_category_must_be_valid(): void
    {
        $this->asUser(null, User::ROLE_OWNER);

        $this->postJson('/api/owner/locations', $this->payload(['category' => 'hotel']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category');
    }

    public function test_customer_cannot_create_location(): void
    {
        $this->asUser();

        $this->postJson('/api/owner/locations', $this->payload())->assertForbidden();

        $this->assertDatabaseCount('locations', 0);
    }
}