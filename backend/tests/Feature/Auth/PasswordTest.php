<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        return User::factory()->owner()->create(['password' => 'rahasia123']);
    }

    private function validPayload(): array
    {
        return [
            'current_password' => 'rahasia123',
            'password' => 'rahasia456',
            'password_confirmation' => 'rahasia456',
        ];
    }

    public function test_current_password_must_be_correct(): void
    {
        $user = $this->createOwner();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', array_merge($this->validPayload(), [
                'current_password' => 'salah999',
            ]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'Kata sandi lama salah.');
    }

    public function test_new_password_must_differ_from_old_one(): void
    {
        $user = $this->createOwner();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', [
                'current_password' => 'rahasia123',
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'Kata sandi baru harus berbeda dari kata sandi lama.');
    }

    public function test_user_can_change_password(): void
    {
        $user = $this->createOwner();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', $this->validPayload())
            ->assertOk()
            ->assertJsonPath('message', 'Kata sandi berhasil diubah. Perangkat lain telah dikeluarkan.');

        $this->assertTrue(Hash::check('rahasia456', $user->fresh()->password));
    }

    public function test_other_tokens_are_revoked_but_current_is_kept(): void
    {
        $user = $this->createOwner();
        $this->tokenFor($user, 'hp');
        $this->tokenFor($user, 'tablet');
        $current = $this->tokenFor($user, 'laptop');

        $this->withToken($current)
            ->putJson('/api/me/password', $this->validPayload())
            ->assertOk();

        $this->assertSame(['laptop'], $user->tokens()->pluck('name')->all());
    }

    public function test_only_new_password_works_for_login_afterwards(): void
    {
        $user = $this->createOwner();

        $this->withToken($this->tokenFor($user))
            ->putJson('/api/me/password', $this->validPayload())
            ->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'rahasia123',
        ])->assertUnprocessable();

        $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'rahasia456',
        ])->assertOk();
    }
}