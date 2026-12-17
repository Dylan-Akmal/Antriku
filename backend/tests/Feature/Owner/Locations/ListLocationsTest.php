<?php

namespace Tests\Feature\Owner\Locations;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListLocationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401(): void
    {
        $this->getJson('/api/owner/locations')->assertUnauthorized();
    }

    public function test_customer_and_staff_are_forbidden(): void
    {
        $this->asUser();
        $this->getJson('/api/owner/locations')
            ->assertForbidden()
            ->assertJsonPath('message', 'Anda tidak memiliki akses ke fitur ini.');

        $this->asUser(null, User::ROLE_STAFF);
        $this->getJson('/api/owner/locations')->assertForbidden();
    }

    public function test_owner_only_sees_own_locations(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        Location::factory()->count(2)->create(['owner_id' => $owner->id]);
        Location::factory()->create();

        $this->getJson('/api/owner/locations')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_services_and_counters_are_counted(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $location->services()->create(['name' => 'Poli Umum', 'prefix' => 'A']);
        $location->services()->create(['name' => 'Farmasi', 'prefix' => 'B']);
        $location->counters()->create(['name' => 'Loket 1']);

        $this->getJson('/api/owner/locations')
            ->assertOk()
            ->assertJsonPath('data.0.services_count', 2)
            ->assertJsonPath('data.0.counters_count', 1);
    }

    public function test_search_filters_by_name(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        Location::factory()->create(['owner_id' => $owner->id, 'name' => 'Barbershop Rapi']);
        Location::factory()->create(['owner_id' => $owner->id, 'name' => 'Klinik Sehat']);

        $this->getJson('/api/owner/locations?search=rapi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Barbershop Rapi');
    }

    public function test_results_are_paginated_by_fifteen(): void
    {
        $owner = $this->asUser(null, User::ROLE_OWNER);
        Location::factory()->count(16)->create(['owner_id' => $owner->id]);

        $this->getJson('/api/owner/locations')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16)
            ->assertJsonPath('meta.last_page', 2);
    }
}