<?php

namespace Tests\Feature\Owner\Counters;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateCounterTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;
    private Service $poli;
    private Service $farmasi;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->asUser(null, User::ROLE_OWNER);
        $this->location = Location::factory()->create(['owner_id' => $owner->id]);
        $this->poli = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'A']);
        $this->farmasi = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'B']);
    }

    private function url(): string
    {
        return "/api/owner/locations/{$this->location->id}/counters";
    }

    public function test_counter_is_created_closed_with_services(): void
    {
        $this->postJson($this->url(), [
            'name' => 'Loket 1',
            'service_ids' => [$this->poli->id, $this->farmasi->id],
        ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Loket 1')
            ->assertJsonPath('data.status', 'closed')
            ->assertJsonCount(2, 'data.services');

        $this->assertDatabaseCount('counter_service', 2);
    }

    public function test_name_must_be_unique_within_location(): void
    {
        Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 1']);

        $this->postJson($this->url(), ['name' => 'Loket 1', 'service_ids' => [$this->poli->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name' => 'Nama Loket 1 sudah dipakai di tempat ini.']);
    }

    public function test_same_name_is_allowed_in_another_location(): void
    {
        Counter::factory()->create(['name' => 'Loket 1']);

        $this->postJson($this->url(), ['name' => 'Loket 1', 'service_ids' => [$this->poli->id]])
            ->assertCreated();
    }

    public function test_at_least_one_service_is_required(): void
    {
        $this->postJson($this->url(), ['name' => 'Loket 1', 'service_ids' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_ids' => 'Pilih minimal satu layanan.']);
    }

    public function test_service_from_another_location_is_rejected(): void
    {
        $foreign = Service::factory()->create();

        $this->postJson($this->url(), ['name' => 'Loket 1', 'service_ids' => [$foreign->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['service_ids.0' => 'Layanan yang dipilih tidak ditemukan di tempat ini.']);

        $this->assertDatabaseCount('counters', 0);
    }

    public function test_soft_deleted_service_is_rejected(): void
    {
        $this->farmasi->delete();

        $this->postJson($this->url(), ['name' => 'Loket 1', 'service_ids' => [$this->farmasi->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('service_ids.0');
    }

    public function test_duplicate_service_ids_are_rejected(): void
    {
        $this->postJson($this->url(), [
            'name' => 'Loket 1',
            'service_ids' => [$this->poli->id, $this->poli->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('service_ids.1');
    }

    public function test_location_of_another_owner_returns_404_before_validation(): void
    {
        $other = Location::factory()->create();

        $this->postJson("/api/owner/locations/{$other->id}/counters", [])->assertNotFound();
    }
}