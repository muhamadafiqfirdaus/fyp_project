<?php

namespace App\Notifications;

use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class MentorshipMessageReceived extends Notification
{
    use Queueable;

    public function __construct(
        private readonly MentorshipRequest $mentorshipRequest,
        private readonly MentorshipMessage $message,
        private readonly User $sender
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $body = trim((string) $this->message->message);
        $preview = $body !== ''
            ? Str::limit($body, 80)
            : ($this->message->attachment_original_name !== null
                ? 'Attachment: '.$this->message->attachment_original_name
                : 'New message');

        return [
            'type' => 'mentorship_message_received',
            'title' => 'New message from '.$this->sender->name,
            'message' => $preview,
            'mentorship_request_id' => $this->mentorshipRequest->getKey(),
            'message_id' => $this->message->getKey(),
            'sender_id' => $this->sender->id,
            'url' => route('mentorship.messages.show', $this->mentorshipRequest),
        ];
    }
}
