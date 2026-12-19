<?php

namespace Tests\Feature\Push;

use App\Models\DeviceToken;
use App\Services\Push\FcmPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class FcmPushSenderTest extends TestCase
{
    use RefreshDatabase;

    private function sender(): FcmPushSender
    {
        return new FcmPushSender('proyek-uji', fn () => 'akses-uji');
    }

    public function test_sends_v1_message_with_bearer_token(): void
    {
        Http::fake(['https://fcm.googleapis.com/*' => Http::response(['name' => 'projects/proyek-uji/messages/1'])]);

        $this->sender()->send(['tok-1'], 'Judul', 'Isi', ['code' => 'A001', 'ahead' => 3]);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://fcm.googleapis.com/v1/projects/proyek-uji/messages:send'
            && $request->hasHeader('Authorization', 'Bearer akses-uji')
            && $request['message']['token'] === 'tok-1'
            && $request['message']['notification']['title'] === 'Judul'
            && $request['message']['data']['ahead'] === '3');
    }

    public function test_unregistered_token_is_removed(): void
    {
        foreach (['tok-ok', 'tok-mati'] as $token) {
            DeviceToken::query()->forceCreate([
                'token' => $token,
                'guest_id' => (string) Str::uuid(),
                'platform' => 'android',
                'last_seen_at' => now(),
            ]);
        }

        Http::fake([
            'https://fcm.googleapis.com/*' => Http::sequence()
                ->push(['name' => 'ok'])
                ->push(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404),
        ]);

        $this->sender()->send(['tok-ok', 'tok-mati'], 'Judul', 'Isi');

        $this->assertDatabaseHas('device_tokens', ['token' => 'tok-ok']);
        $this->assertDatabaseMissing('device_tokens', ['token' => 'tok-mati']);
    }

    public function test_empty_data_is_not_sent(): void
    {
        Http::fake(['https://fcm.googleapis.com/*' => Http::response(['name' => 'ok'])]);

        $this->sender()->send(['tok-1'], 'Judul', 'Isi');

        Http::assertSent(fn (Request $request) => ! array_key_exists('data', $request['message']));
    }
}