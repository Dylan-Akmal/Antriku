<?php

namespace Tests\Feature\Catalog;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BrowseLocationsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
    }

    private function location(array $attributes = []): Location
    {
        return Location::factory()
            ->withDefaultHours()
            ->create(array_merge(['owner_id' => $this->owner->id], $attributes));
    }

    public function test_guest_can_browse_sorted_by_name_without_owner_data(): void
    {
        $this->location(['name' => 'Pangkas Rapi']);
        $this->location(['name' => 'Klinik Sehat']);

        $this->getJson('/api/locations')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Klinik Sehat')
            ->assertJsonPath('data.1.name', 'Pangkas Rapi')
            ->assertJsonMissingPath('data.0.owner_id');
    }

    public function test_search_matches_name_or_address(): void
    {
        $this->location(['name' => 'Klinik Sehat', 'address' => 'Jl. Raya Bojongsoang 1']);
        $this->location(['name' => 'Pangkas Rapi', 'address' => 'Jl. Sukabirus 10']);
        $this->location(['name' => 'Bengkel Jaya', 'address' => 'Jl. Buah Batu 5']);

        $this->getJson('/api/locations?search=klinik')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Klinik Sehat');

        $this->getJson('/api/locations?search=sukabirus')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Pangkas Rapi');
    }

    public function test_city_and_category_filters(): void
    {
        $this->location(['name' => 'Klinik A', 'city' => 'Bandung', 'category' => 'clinic']);
        $this->location(['name' => 'Klinik B', 'city' => 'Jakarta', 'category' => 'clinic']);
        $this->location(['name' => 'Pangkas C', 'city' => 'Bandung', 'category' => 'barbershop']);

        $this->getJson('/api/locations?city=Bandung')
            ->assertJsonCount(2, 'data');

        $this->getJson('/api/locations?city=Bandung&category=clinic')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Klinik A');
    }

    public function test_invalid_category_is_rejected(): void
    {
        $this->getJson('/api/locations?category=kolam')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category']);
    }

    public function test_results_are_paginated_by_fifteen(): void
    {
        for ($i = 1; $i <= 16; $i++) {
            $this->location(['name' => sprintf('Tempat %02d', $i)]);
        }

        $this->getJson('/api/locations')
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 16);

        $this->getJson('/api/locations?page=2')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Tempat 16');
    }

    public function test_location_is_open_during_opening_hours(): void
    {
        $this->location();
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00')); // Senin

        $this->getJson('/api/locations')
            ->assertJsonPath('data.0.is_open_now', true);
    }

    public function test_location_is_closed_outside_hours_and_on_sunday(): void
    {
        $this->location();

        $this->travelTo(Carbon::parse('2026-12-14 19:00:00')); // Senin malam
        $this->getJson('/api/locations')->assertJsonPath('data.0.is_open_now', false);

        $this->travelTo(Carbon::parse('2026-12-20 10:00:00')); // Minggu
        $this->getJson('/api/locations')->assertJsonPath('data.0.is_open_now', false);
    }

    public function test_paused_location_is_not_open(): void
    {
        $this->location(['is_paused' => true, 'pause_reason' => 'Dokter sedang cuti']);
        $this->travelTo(Carbon::parse('2026-12-14 10:00:00'));

        $this->getJson('/api/locations')
            ->assertJsonPath('data.0.is_paused', true)
            ->assertJsonPath('data.0.pause_reason', 'Dokter sedang cuti')
            ->assertJsonPath('data.0.is_open_now', false);
    }
}