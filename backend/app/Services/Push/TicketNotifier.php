<?php

namespace App\Services\Push;

use App\Models\DeviceToken;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\Queue\EtaCalculator;

class TicketNotifier
{
    public function __construct(
        private readonly PushSender $sender,
        private readonly EtaCalculator $eta,
    ) {}

    public function ticketCalled(Ticket $ticket): void
    {
        $tokens = $this->tokensFor($ticket);

        if ($tokens === []) {
            return;
        }

        $ticket->loadMissing('counter');

        $this->sender->send(
            $tokens,
            'Giliran Anda!',
            "Nomor {$ticket->code} silakan ke {$ticket->counter->name}.",
            [
                'type' => 'ticket_called',
                'public_token' => $ticket->public_token,
                'code' => $ticket->code,
            ],
        );
    }

    /**
     * Kirim "sebentar lagi" sekali per tiket saat posisinya masuk ambang layanan.
     */
    public function checkNearTurn(int $locationId): void
    {
        $today = today()->toDateString();

        $services = Service::query()
            ->where('location_id', $locationId)
            ->where('is_active', true)
            ->get();

        foreach ($services as $service) {
            foreach ($this->eta->waitingPositions($service, $today) as $position) {
                /** @var Ticket $ticket */
                $ticket = $position['ticket'];

                $isNear = $position['ahead'] <= (int) $service->notify_before_count
                    || $position['minutes'] <= (int) $service->notify_before_minutes;

                if (! $isNear || $ticket->near_notified_at) {
                    continue;
                }

                $tokens = $this->tokensFor($ticket);

                if ($tokens === []) {
                    continue;
                }

                $body = $position['ahead'] === 0
                    ? "Nomor {$ticket->code} dipanggil berikutnya. Bersiaplah."
                    : "Nomor {$ticket->code}: {$position['ahead']} orang lagi, sekitar {$position['minutes']} menit.";

                $this->sender->send($tokens, 'Sebentar lagi giliran Anda', $body, [
                    'type' => 'ticket_near',
                    'public_token' => $ticket->public_token,
                    'code' => $ticket->code,
                ]);

                $ticket->forceFill(['near_notified_at' => now()])->save();
            }
        }
    }

    /**
     * @return array<int, string>
     */
    public function tokensFor(Ticket $ticket): array
    {
        if ($ticket->user_id) {
            return DeviceToken::query()->where('user_id', $ticket->user_id)->pluck('token')->all();
        }

        if ($ticket->guest_id) {
            return DeviceToken::query()->where('guest_id', $ticket->guest_id)->pluck('token')->all();
        }

        return [];
    }
}