<?php

namespace App\Notifications;

use App\Models\MentorshipRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentorshipCompletionRequested extends Notification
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
        $title = $this->mentorshipRequest->title ?? $this->mentorshipRequest->topic ?? 'your mentorship';

        return [
            'type' => 'mentorship_completion_requested',
            'title' => 'Confirm mentorship completion',
            'message' => $alumniName.' marked "'.$title.'" as ready to close. Confirm completion when you are done.',
            'mentorship_request_id' => $this->mentorshipRequest->getKey(),
            'alumni_id' => $this->mentorshipRequest->alumni_id,
            'url' => route('mentorship.index'),
        ];
    }
}
