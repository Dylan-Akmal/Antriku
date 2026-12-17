<?php

namespace Tests\Feature\Owner\Counters;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UpdateCounterTest extends TestCase
{
    use RefreshDatabase;

    private Counter $counter;
    private Service $poli;
    private Service $farmasi;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->asUser(null, User::ROLE_OWNER);
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $this->poli = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'A']);
        $this->farmasi = Service::factory()->create(['location_id' => $location->id, 'prefix' => 'B']);
        $this->counter = Counter::factory()->create(['location_id' => $location->id, 'name' => 'Loket 1']);
        $this->counter->services()->attach([$this->poli->id, $this->farmasi->id]);
    }

    public function test_name_and_services_are_replaced(): void
    {
        $this->putJson("/api/owner/counters/{$this->counter->id}", [
            'name' => 'Loket Farmasi',
            'service_ids' => [$this->farmasi->id],
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Loket Farmasi')
            ->assertJsonCount(1, 'data.services')
            ->assertJsonPath('data.services.0.prefix', 'B');

        $this->assertDatabaseCount('counter_service', 1);
    }

    public function test_counter_can_keep_its_own_name(): void
    {
        $this->putJson("/api/owner/counters/{$this->counter->id}", [
            'name' => 'Loket 1',
            'service_ids' => [$this->poli->id],
        ])->assertOk();
    }

    public function test_cannot_take_name_of_sibling_counter(): void
    {
        Counter::factory()->create(['location_id' => $this->counter->location_id, 'name' => 'Loket 2']);

        $this->putJson("/api/owner/counters/{$this->counter->id}", [
            'name' => 'Loket 2',
            'service_ids' => [$this->poli->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_counter_of_another_owner_returns_404_before_validation(): void
    {
        $other = Counter::factory()->create();

        $this->putJson("/api/owner/counters/{$other->id}", [])->assertNotFound();
    }
}