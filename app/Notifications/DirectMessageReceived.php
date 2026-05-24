<?php

namespace App\Notifications;

use App\Models\Conversation;
use App\Models\DirectMessage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class DirectMessageReceived extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Conversation $conversation,
        private readonly DirectMessage $message,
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
        $body = trim((string) $this->message->body);
        $preview = $body !== ''
            ? Str::limit($body, 80)
            : ($this->message->attachment_original_name !== null
                ? 'Attachment: '.$this->message->attachment_original_name
                : 'New message');

        return [
            'type' => 'direct_message_received',
            'title' => 'New message from '.$this->sender->name,
            'message' => $preview,
            'conversation_id' => $this->conversation->id,
            'message_id' => $this->message->id,
            'sender_id' => $this->sender->id,
            'url' => route('messages.show', $this->conversation),
        ];
    }
}
