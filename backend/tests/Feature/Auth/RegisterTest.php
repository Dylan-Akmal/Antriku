<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Leeah',
            'email' => 'leeah@antriku.test',
            'phone' => '081234567890',
            'role' => 'customer',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'device_name' => 'phpunit',
        ], $overrides);
    }

    public function test_customer_can_register(): void
    {
        $this->postJson('/api/auth/register', $this->payload())
            ->assertCreated()
            ->assertJsonStructure([
                'token',
                'user' => ['id', 'name', 'email', 'phone', 'role', 'created_at'],
            ])
            ->assertJsonPath('user.role', 'customer')
            ->assertJsonPath('user.email', 'leeah@antriku.test');

        $user = User::where('email', 'leeah@antriku.test')->first();

        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_owner_can_register(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['role' => 'owner']))
            ->assertCreated()
            ->assertJsonPath('user.role', 'owner');
    }

    public function test_cannot_register_as_staff(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['role' => 'staff']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_must_be_unique_regardless_of_case(): void
    {
        User::factory()->create(['email' => 'leeah@antriku.test']);

        $this->postJson('/api/auth/register', $this->payload(['email' => 'LEEAH@Antriku.test']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_email_is_stored_in_lowercase(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['email' => 'Leeah@Antriku.TEST']))
            ->assertCreated()
            ->assertJsonPath('user.email', 'leeah@antriku.test');
    }

    public function test_phone_must_be_valid_indonesian_number(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['phone' => '12345']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.phone.0', 'Format nomor HP tidak valid. Contoh: 081234567890.');
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['password_confirmation' => 'berbeda123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_required_fields_are_validated(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'role', 'password']);
    }
}