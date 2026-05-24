<?php

namespace App\Notifications;

use App\Models\MentorshipRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentorshipRequestRejected extends Notification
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

        $alumniName = $this->mentorshipRequest->alumni?->name ?? 'The mentor';
        $title = $this->mentorshipRequest->title ?? $this->mentorshipRequest->topic ?? 'your mentorship request';

        return [
            'type' => 'mentorship_request_rejected',
            'title' => 'Mentorship request declined',
            'message' => $alumniName.' was unable to take on "'.$title.'" right now.',
            'mentorship_request_id' => $this->mentorshipRequest->getKey(),
            'alumni_id' => $this->mentorshipRequest->alumni_id,
            'url' => route('mentorship.index'),
        ];
    }
}
