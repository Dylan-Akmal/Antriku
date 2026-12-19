<?php

namespace App\Services\Push;

use App\Models\DeviceToken;
use Closure;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Kirim notifikasi lewat FCM HTTP v1, satu permintaan per token.
 */
class FcmPushSender implements PushSender
{
    /**
     * @param  Closure(): string  $accessToken
     */
    public function __construct(
        private readonly string $projectId,
        private readonly Closure $accessToken,
    ) {}

    public function send(array $tokens, string $title, string $body, array $data = []): void
    {
        if ($tokens === []) {
            return;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$this->projectId}/messages:send";
        $accessToken = ($this->accessToken)();

        foreach ($tokens as $token) {
            $response = Http::withToken($accessToken)->post($url, [
                'message' => [
                    'token' => $token,
                    'notification' => ['title' => $title, 'body' => $body],
                    // Nilai data FCM wajib berupa teks.
                    'data' => array_map(fn ($value) => (string) $value, $data),
                    'android' => [
                        'priority' => 'high',
                        'notification' => ['channel_id' => 'antrean', 'sound' => 'default'],
                    ],
                ],
            ]);

            if ($response->successful()) {
                continue;
            }

            // Token sudah tidak berlaku di perangkat: hapus agar tidak dikirimi lagi.
            if ($response->status() === 404 || str_contains($response->body(), 'UNREGISTERED')) {
                DeviceToken::query()->where('token', $token)->delete();

                continue;
            }

            Log::warning('FCM gagal mengirim', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);
        }
    }
}