<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create();
        $token = $this->tokenFor($user);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Berhasil keluar.');

        $this->assertSame(0, $user->tokens()->count());

        // Lupakan user yang tersimpan di guard agar request berikutnya benar-benar memeriksa token.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_logout_keeps_other_devices_signed_in(): void
    {
        $user = User::factory()->create();
        $this->tokenFor($user, 'hp');
        $current = $this->tokenFor($user, 'laptop');

        $this->withToken($current)
            ->postJson('/api/auth/logout')
            ->assertOk();

        $this->assertSame(['hp'], $user->tokens()->pluck('name')->all());
    }

    public function test_logout_removes_given_device_token(): void
    {
        $user = User::factory()->create();
        $user->deviceTokens()->create(['token' => 'fcm-hp-ini', 'platform' => 'android']);
        $user->deviceTokens()->create(['token' => 'fcm-hp-lain', 'platform' => 'android']);

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/auth/logout', ['device_token' => 'fcm-hp-ini'])
            ->assertOk();

        $this->assertDatabaseMissing('device_tokens', ['token' => 'fcm-hp-ini']);
        $this->assertDatabaseHas('device_tokens', ['token' => 'fcm-hp-lain']);
    }

    public function test_logout_does_not_remove_device_token_of_another_user(): void
    {
        $other = User::factory()->create();
        $other->deviceTokens()->create(['token' => 'fcm-orang-lain', 'platform' => 'android']);
        $user = User::factory()->create();

        $this->withToken($this->tokenFor($user))
            ->postJson('/api/auth/logout', ['device_token' => 'fcm-orang-lain'])
            ->assertOk();

        $this->assertDatabaseHas('device_tokens', ['token' => 'fcm-orang-lain']);
    }

    public function test_guest_cannot_logout(): void
    {
        $this->postJson('/api/auth/logout')->assertUnauthorized();
    }
}