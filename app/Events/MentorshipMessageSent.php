<?php

namespace App\Events;

use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MentorshipMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public MentorshipRequest $mentorshipRequest,
        public MentorshipMessage $message
    ) {}

    /**
     * The name the event should broadcast as.
     */
    public function broadcastAs(): string
    {
        return 'mentorship.message.sent';
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('mentorship.request.'.$this->mentorshipRequest->getKey()),
        ];
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->message->loadMissing('sender:id,name');

        return [
            'message' => [
                'id' => $this->message->id,
                'sender' => [
                    'id' => $this->message->sender?->id,
                    'name' => $this->message->sender?->name,
                ],
                'message' => $this->message->message,
                'created_at' => $this->message->created_at?->toDateTimeString(),
            ],
        ];
    }
}

