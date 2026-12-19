<?php

namespace Tests\Feature\Push;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegisterDeviceTest extends TestCase
{
    use RefreshDatabase;

    private function register(array $body, ?string $guestId = null)
    {
        $headers = $guestId ? ['X-Guest-Id' => $guestId] : [];

        return $this->postJson('/api/devices', $body, $headers);
    }

    public function test_guest_registers_device(): void
    {
        $guestId = (string) Str::uuid();

        $this->register(['token' => 'tok-guest', 'platform' => 'android'], $guestId)
            ->assertOk()
            ->assertJsonPath('message', 'Perangkat terdaftar.');

        $this->assertDatabaseHas('device_tokens', [
            'token' => 'tok-guest',
            'guest_id' => $guestId,
            'user_id' => null,
            'platform' => 'android',
        ]);
    }

    public function test_customer_registers_device_without_guest_id(): void
    {
        $customer = User::factory()->create();
        $this->asUser($customer);

        $this->register(['token' => 'tok-user', 'platform' => 'ios'])->assertOk();

        $this->assertDatabaseHas('device_tokens', ['token' => 'tok-user', 'user_id' => $customer->id]);
    }

    public function test_same_token_is_updated_not_duplicated(): void
    {
        $guestId = (string) Str::uuid();
        $this->register(['token' => 'tok-1', 'platform' => 'android'], $guestId)->assertOk();

        $customer = User::factory()->create();
        $this->asUser($customer);
        $this->register(['token' => 'tok-1', 'platform' => 'android'], $guestId)->assertOk();

        $this->assertDatabaseCount('device_tokens', 1);
        $this->assertDatabaseHas('device_tokens', [
            'token' => 'tok-1',
            'user_id' => $customer->id,
            'guest_id' => $guestId,
        ]);
    }

    public function test_guest_must_send_device_id(): void
    {
        $this->register(['token' => 'tok-x', 'platform' => 'android'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['guest_id' => 'Identitas perangkat tamu (X-Guest-Id) wajib dikirim.']);
    }

    public function test_platform_must_be_android_or_ios(): void
    {
        $this->register(['token' => 'tok-x', 'platform' => 'windows'], (string) Str::uuid())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['platform']);
    }

    public function test_device_can_be_unregistered(): void
    {
        DeviceToken::query()->forceCreate([
            'token' => 'tok-old',
            'guest_id' => (string) Str::uuid(),
            'platform' => 'android',
            'last_seen_at' => now(),
        ]);

        $this->deleteJson('/api/devices', ['token' => 'tok-old'])
            ->assertOk()
            ->assertJsonPath('message', 'Perangkat dihapus.');

        $this->assertDatabaseMissing('device_tokens', ['token' => 'tok-old']);
    }
}