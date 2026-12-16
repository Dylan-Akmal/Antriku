<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_profile(): void
    {
        $this->getJson('/api/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Silakan masuk terlebih dahulu.');
    }

    public function test_user_can_view_profile(): void
    {
        $user = $this->asUser();

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', $user->email);
    }

    public function test_user_can_update_profile(): void
    {
        $user = $this->asUser();

        $this->putJson('/api/me', [
            'name' => 'Leeah Baru',
            'email' => 'baru@antriku.test',
            'phone' => '081211112222',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Profil berhasil diperbarui.')
            ->assertJsonPath('user.name', 'Leeah Baru');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'baru@antriku.test',
            'phone' => '081211112222',
        ]);
    }

    public function test_user_can_keep_own_email(): void
    {
        $user = $this->asUser();

        $this->putJson('/api/me', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '081211112222',
        ])->assertOk();
    }

    public function test_cannot_use_email_of_another_user(): void
    {
        User::factory()->create(['email' => 'lain@antriku.test']);
        $this->asUser();

        $this->putJson('/api/me', [
            'name' => 'Leeah',
            'email' => 'lain@antriku.test',
            'phone' => '081211112222',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_role_cannot_be_changed_through_profile(): void
    {
        $user = $this->asUser();

        $this->putJson('/api/me', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => '081211112222',
            'role' => 'owner',
        ])
            ->assertOk()
            ->assertJsonPath('user.role', 'customer');

        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_phone_is_validated_on_update(): void
    {
        $user = $this->asUser();

        $this->putJson('/api/me', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => 'abc',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }
}