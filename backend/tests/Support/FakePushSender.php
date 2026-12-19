<?php

namespace Tests\Support;

use App\Services\Push\PushSender;

/**
 * Menyimpan pesan push di memori agar tes bisa memeriksanya.
 */
class FakePushSender implements PushSender
{
    /** @var array<int, array{tokens: array, title: string, body: string, data: array}> */
    public array $messages = [];

    public function send(array $tokens, string $title, string $body, array $data = []): void
    {
        $this->messages[] = compact('tokens', 'title', 'body', 'data');
    }
}