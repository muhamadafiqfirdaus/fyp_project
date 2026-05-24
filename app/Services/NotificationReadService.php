<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\DirectMessageReceived;
use App\Notifications\MentorshipCompleted;
use App\Notifications\MentorshipCompletionRequested;
use App\Notifications\MentorshipMessageReceived;
use App\Notifications\MentorshipRequestAccepted;
use App\Notifications\MentorshipRequestReceived;
use App\Notifications\MentorshipRequestRejected;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;

class NotificationReadService
{
    /**
     * Mark all unread direct-message notifications for the given conversation as read.
     */
    public function markDirectMessagesRead(User $user, int $conversationId): void
    {
        $this->unreadFor($user)
            ->where('type', DirectMessageReceived::class)
            ->whereJsonContains('data->conversation_id', $conversationId)
            ->update(['read_at' => now()]);
    }

    /**
     * Mark all unread mentorship-message notifications for the given request as read.
     */
    public function markMentorshipMessagesRead(User $user, int $mentorshipRequestId): void
    {
        $this->unreadFor($user)
            ->where('type', MentorshipMessageReceived::class)
            ->whereJsonContains('data->mentorship_request_id', $mentorshipRequestId)
            ->update(['read_at' => now()]);
    }

    /**
     * Mark all unread mentorship state-change notifications for the given request as read.
     */
    public function markMentorshipStateRead(User $user, int $mentorshipRequestId): void
    {
        $this->unreadFor($user)
            ->whereIn('type', [
                MentorshipRequestReceived::class,
                MentorshipRequestAccepted::class,
                MentorshipRequestRejected::class,
                MentorshipCompletionRequested::class,
                MentorshipCompleted::class,
            ])
            ->whereJsonContains('data->mentorship_request_id', $mentorshipRequestId)
            ->update(['read_at' => now()]);
    }

    private function unreadFor(User $user): Builder
    {
        return DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->whereNull('read_at');
    }
}
