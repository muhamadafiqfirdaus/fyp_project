<?php

namespace App\Notifications;

use App\Models\MentorshipRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentorshipRequestReceived extends Notification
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
        $this->mentorshipRequest->loadMissing('student:id,name');

        $studentName = $this->mentorshipRequest->student?->name ?? 'A student';
        $title = $this->mentorshipRequest->title ?? $this->mentorshipRequest->topic ?? 'Mentorship request';

        return [
            'type' => 'mentorship_request_received',
            'title' => 'New mentorship request',
            'message' => $studentName.' sent you a mentorship request: "'.$title.'".',
            'mentorship_request_id' => $this->mentorshipRequest->getKey(),
            'student_id' => $this->mentorshipRequest->student_id,
            'url' => route('mentorship.index'),
        ];
    }
}
