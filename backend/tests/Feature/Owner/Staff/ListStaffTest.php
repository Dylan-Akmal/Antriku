<?php

namespace Tests\Feature\Owner\Staff;

use App\Models\Counter;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListStaffTest extends TestCase
{
    use RefreshDatabase;

    private function assign(Location $location, User $staff): void
    {
        $location->staff()->attach($staff->id, ['created_at' => now()]);
    }

    public function test_owner_sees_staff_sorted_by_name_with_current_counter(): void
    {
        $owner = User::factory()->owner()->create();
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $zaki = User::factory()->staff()->create(['name' => 'Zaki']);
        $bima = User::factory()->staff()->create(['name' => 'Bima']);
        $this->assign($location, $zaki);
        $this->assign($location, $bima);
        Counter::factory()->openBy($bima)->create([
            'location_id' => $location->id,
            'name' => 'Loket 1',
        ]);

        $this->asUser($owner);

        $response = $this->getJson("/api/owner/locations/{$location->id}/staff")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Bima')
            ->assertJsonPath('data.0.current_counter.name', 'Loket 1')
            ->assertJsonPath('data.0.current_counter.status', 'open')
            ->assertJsonPath('data.1.name', 'Zaki')
            ->assertJsonPath('data.1.current_counter', null);

        $this->assertNotNull($response->json('data.0.assigned_at'));
    }

    public function test_staff_of_other_location_is_not_listed(): void
    {
        $owner = User::factory()->owner()->create();
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $other = Location::factory()->create(['owner_id' => $owner->id]);
        $this->assign($location, User::factory()->staff()->create(['name' => 'Bima']));
        $this->assign($other, User::factory()->staff()->create(['name' => 'Sari']));

        $this->asUser($owner);

        $this->getJson("/api/owner/locations/{$location->id}/staff")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Bima');
    }

    public function test_location_of_another_owner_returns_404(): void
    {
        $location = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);

        $this->asUser(User::factory()->owner()->create());

        $this->getJson("/api/owner/locations/{$location->id}/staff")
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_staff_cannot_open_staff_list(): void
    {
        $owner = User::factory()->owner()->create();
        $location = Location::factory()->create(['owner_id' => $owner->id]);
        $staff = User::factory()->staff()->create();
        $this->assign($location, $staff);

        $this->asUser($staff);

        $this->getJson("/api/owner/locations/{$location->id}/staff")
            ->assertForbidden();
    }
}