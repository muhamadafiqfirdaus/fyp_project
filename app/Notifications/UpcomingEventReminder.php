<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class UpcomingEventReminder extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Event $event
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Event reminder',
            'message' => 'Your event "'.$this->event->title.'" starts soon.',
            'event_id' => $this->event->getKey(),
            'starts_at' => $this->event->starts_at?->toIso8601String(),
            'event_url' => route('events.show', $this->event),
        ];
    }
}
