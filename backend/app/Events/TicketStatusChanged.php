<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Perubahan status satu tiket, hanya untuk pemegang public_token-nya.
 */
class TicketStatusChanged implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public readonly string $publicToken,
        public readonly array $payload,
    ) {}

    public function broadcastOn(): array
    {
        return [new Channel("tickets.{$this->publicToken}")];
    }

    public function broadcastAs(): string
    {
        return 'ticket.status';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}