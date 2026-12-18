<?php

namespace Tests\Unit\Queue;

use App\Models\Ticket;
use App\Services\Queue\PriorityPicker;
use Tests\TestCase;

class PriorityPickerTest extends TestCase
{
    private function ticket(int $number, bool $priority = false): Ticket
    {
        return (new Ticket)->forceFill([
            'id' => $number,
            'number' => $number,
            'is_priority' => $priority,
        ]);
    }

    public function test_regular_tickets_follow_number_order(): void
    {
        $order = (new PriorityPicker)->order(
            collect([$this->ticket(3), $this->ticket(1), $this->ticket(2)]),
            0,
            3,
        );

        $this->assertSame([1, 2, 3], $order->pluck('number')->all());
    }

    public function test_priority_is_inserted_after_interval_regular_tickets(): void
    {
        $waiting = collect([
            $this->ticket(1), $this->ticket(2), $this->ticket(3), $this->ticket(4), $this->ticket(5),
            $this->ticket(6, true), $this->ticket(7, true),
        ]);

        $order = (new PriorityPicker)->order($waiting, 0, 2);

        $this->assertSame([1, 2, 6, 3, 4, 7, 5], $order->pluck('number')->all());
    }

    public function test_priority_goes_first_when_streak_reached_or_no_regular_left(): void
    {
        $picker = new PriorityPicker;

        $this->assertSame(
            [2, 1],
            $picker->order(collect([$this->ticket(1), $this->ticket(2, true)]), 3, 3)->pluck('number')->all(),
        );

        $this->assertSame(
            [4, 5],
            $picker->order(collect([$this->ticket(5, true), $this->ticket(4, true)]), 0, 3)->pluck('number')->all(),
        );
    }
}