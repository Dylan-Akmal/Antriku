<?php

namespace Tests\Feature\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PauseResumeCloseCounterTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private Service $service;

    private User $staff;

    private Counter $counter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->service = Service::factory()->create(['location_id' => $this->location->id, 'prefix' => 'A']);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->counter = Counter::factory()->openBy($this->staff)->create([
            'location_id' => $this->location->id,
            'name' => 'Loket 1',
        ]);

        $this->asUser($this->staff);
    }

    private function act(string $action)
    {
        return $this->postJson("/api/staff/counters/{$this->counter->id}/{$action}");
    }

    public function test_staff_can_pause_and_resume(): void
    {
        $this->act('pause')
            ->assertOk()
            ->assertJsonPath('message', 'Loket dijeda sementara.')
            ->assertJsonPath('data.status', 'paused');

        $this->act('resume')
            ->assertOk()
            ->assertJsonPath('message', 'Loket dilanjutkan.')
            ->assertJsonPath('data.status', 'open');
    }

    public function test_close_releases_counter(): void
    {
        $this->act('close')
            ->assertOk()
            ->assertJsonPath('message', 'Loket ditutup.')
            ->assertJsonPath('data.status', 'closed');

        $counter = $this->counter->fresh();
        $this->assertNull($counter->current_staff_id);
        $this->assertNull($counter->opened_at);
    }

    public function test_other_staff_cannot_close_counter(): void
    {
        $sari = User::factory()->staff()->create();
        $this->location->staff()->attach($sari->id, ['created_at' => now()]);
        $this->asUser($sari);

        $this->act('close')
            ->assertForbidden()
            ->assertJsonPath('message', 'Loket ini tidak sedang Anda pegang.');

        $this->assertSame(Counter::STATUS_OPEN, $this->counter->fresh()->status);
    }

    public function test_cannot_close_while_serving_a_ticket(): void
    {
        Ticket::factory()->forService($this->service)->serving($this->counter)->create();

        $this->act('close')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Selesaikan antrean A001 terlebih dahulu.');
    }

    public function test_cannot_pause_while_calling_a_ticket(): void
    {
        Ticket::factory()->forService($this->service)->called($this->counter)->create();

        $this->act('pause')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Selesaikan antrean A001 terlebih dahulu.');
    }

    public function test_staff_can_open_another_counter_after_closing(): void
    {
        $loket2 = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 2']);

        $this->act('close')->assertOk();

        $this->postJson("/api/staff/counters/{$loket2->id}/open")
            ->assertOk()
            ->assertJsonPath('data.status', 'open');
    }
}