<?php

namespace App\Notifications;

use App\Models\MentorshipRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentorshipCompleted extends Notification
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

        $studentName = $this->mentorshipRequest->student?->name ?? 'The student';
        $title = $this->mentorshipRequest->title ?? $this->mentorshipRequest->topic ?? 'the mentorship';

        return [
            'type' => 'mentorship_completed',
            'title' => 'Mentorship completed',
            'message' => $studentName.' confirmed "'.$title.'" is complete. Points have been awarded.',
            'mentorship_request_id' => $this->mentorshipRequest->getKey(),
            'student_id' => $this->mentorshipRequest->student_id,
            'url' => route('mentorship.index'),
        ];
    }
}
