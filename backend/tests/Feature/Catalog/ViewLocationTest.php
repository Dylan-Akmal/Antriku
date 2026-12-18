<?php

namespace Tests\Feature\Catalog;

use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ViewLocationTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::factory()->withDefaultHours()->create([
            'owner_id' => User::factory()->owner()->create()->id,
            'name' => 'Klinik Sehat',
            'slug' => 'klinik-sehat',
        ]);
    }

    public function test_guest_sees_detail_with_hours_and_active_services_only(): void
    {
        Service::factory()->create([
            'location_id' => $this->location->id,
            'name' => 'Poli Umum',
            'prefix' => 'A',
        ]);
        Service::factory()->inactive()->create([
            'location_id' => $this->location->id,
            'prefix' => 'B',
        ]);
        Service::factory()->create([
            'location_id' => $this->location->id,
            'prefix' => 'C',
        ])->delete();

        $this->getJson('/api/locations/klinik-sehat')
            ->assertOk()
            ->assertJsonPath('data.name', 'Klinik Sehat')
            ->assertJsonCount(7, 'data.hours')
            ->assertJsonCount(1, 'data.services')
            ->assertJsonPath('data.services.0.name', 'Poli Umum')
            ->assertJsonPath('data.services.0.prefix', 'A')
            ->assertJsonMissingPath('data.owner_id');
    }

    public function test_unknown_slug_returns_404(): void
    {
        $this->getJson('/api/locations/tidak-ada')
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_numeric_id_is_not_accepted_as_slug(): void
    {
        $this->getJson('/api/locations/'.$this->location->id)
            ->assertNotFound();
    }
}