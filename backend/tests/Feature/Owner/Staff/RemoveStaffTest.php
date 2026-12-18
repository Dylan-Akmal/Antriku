<?php

namespace Tests\Feature\Owner\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RemoveStaffTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Location $location;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
        $this->location = Location::factory()->create(['owner_id' => $this->owner->id]);
        $this->staff = User::factory()->staff()->create();
        $this->location->staff()->attach($this->staff->id, ['created_at' => now()]);
        $this->asUser($this->owner);
    }

    private function url(?Location $location = null, ?User $staff = null): string
    {
        return '/api/owner/locations/'.($location ?? $this->location)->id
            .'/staff/'.($staff ?? $this->staff)->id;
    }

    private function openCounter(?Location $location = null): Counter
    {
        return Counter::factory()->openBy($this->staff)->create([
            'location_id' => ($location ?? $this->location)->id,
            'name' => 'Loket 1',
        ]);
    }

    private function ticketAt(Counter $counter, string $status): Ticket
    {
        $service = Service::factory()->create(['location_id' => $counter->location_id]);

        return Ticket::query()->forceCreate([
            'location_id' => $counter->location_id,
            'service_id' => $service->id,
            'queue_date' => today(),
            'number' => 1,
            'code' => $service->prefix.'001',
            'public_token' => Str::random(32),
            'source' => 'walk_in',
            'guest_name' => 'Tamu',
            'status' => $status,
            'counter_id' => $counter->id,
        ]);
    }

    public function test_assignment_is_removed_but_account_is_kept(): void
    {
        $this->deleteJson($this->url())
            ->assertOk()
            ->assertJsonPath('message', 'Penugasan petugas dicabut.');

        $this->assertDatabaseMissing('location_staff', [
            'location_id' => $this->location->id,
            'user_id' => $this->staff->id,
        ]);
        $this->assertDatabaseHas('users', ['id' => $this->staff->id]);
    }

    public function test_assignment_in_other_location_is_kept(): void
    {
        $other = Location::factory()->create(['owner_id' => $this->owner->id]);
        $other->staff()->attach($this->staff->id, ['created_at' => now()]);

        $this->deleteJson($this->url())->assertOk();

        $this->assertDatabaseHas('location_staff', [
            'location_id' => $other->id,
            'user_id' => $this->staff->id,
        ]);
    }

    public function test_counter_held_by_staff_is_closed(): void
    {
        $counter = $this->openCounter();

        $this->deleteJson($this->url())->assertOk();

        $counter->refresh();
        $this->assertSame(Counter::STATUS_CLOSED, $counter->status);
        $this->assertNull($counter->current_staff_id);
        $this->assertNull($counter->opened_at);
    }

    public function test_counter_in_other_location_stays_open(): void
    {
        $other = Location::factory()->create(['owner_id' => $this->owner->id]);
        $other->staff()->attach($this->staff->id, ['created_at' => now()]);
        $counter = $this->openCounter($other);

        $this->deleteJson($this->url())->assertOk();

        $counter->refresh();
        $this->assertSame(Counter::STATUS_OPEN, $counter->status);
        $this->assertSame($this->staff->id, $counter->current_staff_id);
    }

    public function test_staff_serving_a_ticket_cannot_be_removed(): void
    {
        $counter = $this->openCounter();
        $this->ticketAt($counter, 'serving');

        $this->deleteJson($this->url())
            ->assertStatus(409)
            ->assertJsonPath('message', 'Petugas masih melayani antrean di Loket 1.');

        $this->assertDatabaseHas('location_staff', [
            'location_id' => $this->location->id,
            'user_id' => $this->staff->id,
        ]);
        $this->assertSame(Counter::STATUS_OPEN, $counter->refresh()->status);
    }

    public function test_finished_ticket_does_not_block_removal(): void
    {
        $counter = $this->openCounter();
        $this->ticketAt($counter, 'done');

        $this->deleteJson($this->url())->assertOk();

        $this->assertSame(Counter::STATUS_CLOSED, $counter->refresh()->status);
    }

    public function test_unassigned_staff_returns_404(): void
    {
        $stranger = User::factory()->staff()->create();

        $this->deleteJson($this->url(staff: $stranger))
            ->assertNotFound();
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $other = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $other->staff()->attach($this->staff->id, ['created_at' => now()]);

        $this->deleteJson($this->url($other))
            ->assertNotFound();

        $this->assertDatabaseHas('location_staff', [
            'location_id' => $other->id,
            'user_id' => $this->staff->id,
        ]);
    }
}