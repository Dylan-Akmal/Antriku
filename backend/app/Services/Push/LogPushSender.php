<?php

namespace App\Services\Push;

use Illuminate\Support\Facades\Log;

/**
 * Pengganti FCM untuk tes dan komputer tanpa kredensial: hanya mencatat ke log.
 */
class LogPushSender implements PushSender
{
    public function send(array $tokens, string $title, string $body, array $data = []): void
    {
        if ($tokens === []) {
            return;
        }

        Log::info('Push (log driver)', compact('tokens', 'title', 'body', 'data'));
    }
}