<?php

namespace App\Notifications;

use App\Models\MentorshipRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentorshipRequestAccepted extends Notification
{
    use Queueable;

    public function __construct(
        private readonly MentorshipRequest $mentorshipRequest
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
        $this->mentorshipRequest->loadMissing('alumni:id,name');

        $alumniName = $this->mentorshipRequest->alumni?->name ?? 'Your mentor';
        $title = $this->mentorshipRequest->title ?? $this->mentorshipRequest->topic ?? 'your mentorship request';

        return [
            'type' => 'mentorship_request_accepted',
            'title' => 'Mentorship request accepted',
            'message' => $alumniName.' accepted "'.$title.'". You can start messaging now.',
            'mentorship_request_id' => $this->mentorshipRequest->getKey(),
            'alumni_id' => $this->mentorshipRequest->alumni_id,
            'url' => route('mentorship.messages.show', $this->mentorshipRequest),
        ];
    }
}
