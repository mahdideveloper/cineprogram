<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** Live map / planner board update for one shoot day. */
class CallTimeUpdated implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public int $shootDayId, public array $callTime) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('shoot-day.'.$this->shootDayId)];
    }

    public function broadcastAs(): string
    {
        return 'call-time';
    }
}
