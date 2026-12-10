<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

final class SectionStandingsChanged implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public int $sectionId) {}

    public function broadcastOn(): array
    {
        return [new Channel('section-standings.'.$this->sectionId)];
    }

    public function broadcastAs(): string
    {
        return 'section-standings.changed';
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
