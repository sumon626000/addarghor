<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class DiscussionChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $groupId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('discussion.'.$this->groupId);
    }

    public function broadcastAs(): string
    {
        return 'discussion.changed';
    }

    public function broadcastWith(): array
    {
        return [];
    }
}
