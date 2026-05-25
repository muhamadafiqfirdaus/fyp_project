<?php

namespace App\Notifications;

use App\Models\MentorshipRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentorshipCancelled extends Notification
{
    use Queueable;

    public function __construct(
        private readonly MentorshipRequest $mentorshipRequest,
        private readonly User $cancelledBy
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
        $title = $this->mentorshipRequest->title
            ?? $this->mentorshipRequest->topic
            ?? 'Mentorship';

        $message = $this->cancelledBy->name.' cancelled "'.$title.'".';

        $reason = $this->mentorshipRequest->cancellation_reason;
        if (is_string($reason) && trim($reason) !== '') {
            $message .= ' Reason: '.$reason;
        }

        return [
            'type' => 'mentorship_cancelled',
            'title' => 'Mentorship cancelled',
            'message' => $message,
            'mentorship_request_id' => (int) $this->mentorshipRequest->getKey(),
            'cancelled_by_id' => (int) $this->cancelledBy->id,
            'cancelled_by_name' => $this->cancelledBy->name,
            'url' => route('mentorship.index'),
        ];
    }
}
