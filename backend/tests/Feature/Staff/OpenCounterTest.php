<?php

namespace Tests\Feature\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpenCounterTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private User $staff;

    private Counter $loket1;

    private Counter $loket2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $this->staff = $this->assignedStaff('Bima');
        $this->loket1 = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 1']);
        $this->loket2 = Counter::factory()->create(['location_id' => $this->location->id, 'name' => 'Loket 2']);
    }

    private function assignedStaff(string $name): User
    {
        $staff = User::factory()->staff()->create(['name' => $name]);
        $this->location->staff()->attach($staff->id, ['created_at' => now()]);

        return $staff;
    }

    private function open(Counter $counter)
    {
        return $this->postJson("/api/staff/counters/{$counter->id}/open");
    }

    public function test_staff_opens_closed_counter(): void
    {
        $this->asUser($this->staff);

        $this->open($this->loket1)
            ->assertOk()
            ->assertJsonPath('message', 'Loket dibuka.')
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.current_staff.id', $this->staff->id);

        $this->assertNotNull($this->loket1->fresh()->opened_at);
    }

    public function test_opening_own_counter_again_is_harmless(): void
    {
        $this->asUser($this->staff);

        $this->open($this->loket1)->assertOk();
        $this->open($this->loket1)->assertOk()->assertJsonPath('data.status', 'open');
    }

    public function test_counter_used_by_other_staff_is_rejected(): void
    {
        $sari = $this->assignedStaff('Sari');
        $this->loket1->forceFill([
            'status' => Counter::STATUS_OPEN,
            'current_staff_id' => $sari->id,
            'opened_at' => now(),
        ])->save();

        $this->asUser($this->staff);

        $this->open($this->loket1)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Loket sedang dipakai oleh Sari.');
    }

    public function test_staff_must_close_current_counter_before_opening_another(): void
    {
        $this->asUser($this->staff);
        $this->open($this->loket1)->assertOk();

        $this->open($this->loket2)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Tutup Loket 1 terlebih dahulu sebelum membuka loket lain.');

        $this->assertSame(Counter::STATUS_CLOSED, $this->loket2->fresh()->status);
    }

    public function test_counter_of_unassigned_location_returns_404(): void
    {
        $foreign = Counter::factory()->create([
            'location_id' => Location::factory()->create([
                'owner_id' => User::factory()->owner()->create()->id,
            ])->id,
        ]);

        $this->asUser($this->staff);

        $this->open($foreign)->assertNotFound();
    }

    public function test_only_staff_can_open_counter(): void
    {
        $this->asUser(User::factory()->owner()->create());

        $this->open($this->loket1)->assertForbidden();
    }
}