<?php

namespace Tests\Feature\Owner\Staff;

use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AddStaffTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
        $this->location = Location::factory()->create(['owner_id' => $this->owner->id]);
        $this->asUser($this->owner);
    }

    private function url(?Location $location = null): string
    {
        return '/api/owner/locations/'.($location ?? $this->location)->id.'/staff';
    }

    private function newStaffPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Bima',
            'email' => 'bima@antriku.test',
            'phone' => '081233334444',
            'password' => 'rahasia123',
        ], $overrides);
    }

    public function test_new_staff_account_is_created_and_assigned(): void
    {
        $response = $this->postJson($this->url(), $this->newStaffPayload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Bima')
            ->assertJsonPath('data.email', 'bima@antriku.test')
            ->assertJsonPath('data.current_counter', null);

        $this->assertNotNull($response->json('data.assigned_at'));

        $staff = User::where('email', 'bima@antriku.test')->first();
        $this->assertSame(User::ROLE_STAFF, $staff->role);
        $this->assertTrue(Hash::check('rahasia123', $staff->password));
        $this->assertDatabaseHas('location_staff', [
            'location_id' => $this->location->id,
            'user_id' => $staff->id,
        ]);
    }

    public function test_email_is_stored_in_lowercase(): void
    {
        $this->postJson($this->url(), $this->newStaffPayload(['email' => '  BIMA@Antriku.Test ']))
            ->assertCreated()
            ->assertJsonPath('data.email', 'bima@antriku.test');
    }

    public function test_own_staff_from_another_location_is_assigned_without_new_account(): void
    {
        $otherLocation = Location::factory()->create(['owner_id' => $this->owner->id]);
        $staff = User::factory()->staff()->create(['name' => 'Bima', 'email' => 'bima@antriku.test']);
        $otherLocation->staff()->attach($staff->id, ['created_at' => now()]);
        $userCount = User::count();

        $this->postJson($this->url(), ['email' => 'bima@antriku.test'])
            ->assertCreated()
            ->assertJsonPath('data.id', $staff->id)
            ->assertJsonPath('data.name', 'Bima');

        $this->assertSame($userCount, User::count());
        $this->assertDatabaseHas('location_staff', [
            'location_id' => $this->location->id,
            'user_id' => $staff->id,
        ]);
    }

    public function test_staff_of_another_owner_is_rejected(): void
    {
        $otherLocation = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);
        $staff = User::factory()->staff()->create(['email' => 'sari@antriku.test']);
        $otherLocation->staff()->attach($staff->id, ['created_at' => now()]);

        $this->postJson($this->url(), ['email' => 'sari@antriku.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email sudah dipakai akun lain.']);

        $this->assertDatabaseMissing('location_staff', [
            'location_id' => $this->location->id,
            'user_id' => $staff->id,
        ]);
    }

    public function test_customer_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'leeah@antriku.test']);

        $this->postJson($this->url(), ['email' => 'leeah@antriku.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email sudah dipakai akun lain.']);
    }

    public function test_owner_email_is_rejected(): void
    {
        $this->postJson($this->url(), ['email' => $this->owner->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'Email sudah dipakai akun lain.']);
    }

    public function test_already_assigned_staff_returns_409(): void
    {
        $staff = User::factory()->staff()->create(['email' => 'bima@antriku.test']);
        $this->location->staff()->attach($staff->id, ['created_at' => now()]);

        $this->postJson($this->url(), ['email' => 'bima@antriku.test'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Petugas sudah ditugaskan di tempat ini.');
    }

    public function test_new_email_requires_account_data(): void
    {
        $this->postJson($this->url(), ['email' => 'baru@antriku.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'password']);

        $this->assertDatabaseMissing('users', ['email' => 'baru@antriku.test']);
    }

    public function test_phone_and_password_are_validated(): void
    {
        $this->postJson($this->url(), $this->newStaffPayload([
            'phone' => '12345',
            'password' => 'pendek',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'password']);
    }

    public function test_location_of_another_owner_returns_404_before_validation(): void
    {
        $otherLocation = Location::factory()->create([
            'owner_id' => User::factory()->owner()->create()->id,
        ]);

        $this->postJson($this->url($otherLocation), [])
            ->assertNotFound();
    }
}