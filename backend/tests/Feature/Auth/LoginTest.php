<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function createOwner(): User
    {
        return User::factory()->owner()->create([
            'email' => 'owner@antriku.test',
            'password' => 'rahasia123',
        ]);
    }

    public function test_user_can_login(): void
    {
        $this->createOwner();

        $this->postJson('/api/auth/login', [
            'email' => 'owner@antriku.test',
            'password' => 'rahasia123',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'role']])
            ->assertJsonPath('user.role', 'owner');
    }

    public function test_login_email_is_case_insensitive(): void
    {
        $this->createOwner();

        $this->postJson('/api/auth/login', [
            'email' => 'OWNER@Antriku.Test',
            'password' => 'rahasia123',
        ])->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->createOwner();

        $this->postJson('/api/auth/login', [
            'email' => 'owner@antriku.test',
            'password' => 'salah123',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');
    }

    public function test_unknown_email_gets_the_same_message(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'tidakada@antriku.test',
            'password' => 'rahasia123',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Email atau kata sandi salah.');
    }

    public function test_issued_token_can_access_profile(): void
    {
        $this->createOwner();

        $token = $this->postJson('/api/auth/login', [
            'email' => 'owner@antriku.test',
            'password' => 'rahasia123',
        ])->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'owner@antriku.test');
    }

    public function test_login_is_throttled_after_ten_attempts(): void
    {
        $this->createOwner();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => 'owner@antriku.test',
                'password' => 'salah123',
            ])->assertUnprocessable();
        }

        $response = $this->postJson('/api/auth/login', [
            'email' => 'owner@antriku.test',
            'password' => 'rahasia123',
        ]);

        $response->assertStatus(429);
        $this->assertStringStartsWith('Terlalu banyak percobaan', $response->json('message'));
    }
}