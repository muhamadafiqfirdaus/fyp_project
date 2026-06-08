<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\PostingStatus;
use App\Models\Event;
use App\Models\MentorshipRequest;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class AlumniDashboardService
{
    /**
     * Build the alumni-specific operational dashboard summary.
     *
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $user->loadMissing('alumniProfile');

        $mentorship = $this->mentorshipSummary($user);
        $postings = $this->postingSummary($user);
        $events = $this->eventSummary($user);

        return [
            'profile' => [
                'completion' => $user->profileCompletion(),
                'job_title' => $user->alumniProfile?->job_title,
                'company' => $user->alumniProfile?->current_company ?? $user->alumniProfile?->company,
                'industry' => $user->alumniProfile?->industry,
                'open_to_mentorship' => (bool) ($user->alumniProfile?->is_open_to_mentorship ?? false),
            ],
            'action_items' => $this->actionItems($user, $mentorship, $postings, $events),
            'mentorship' => $mentorship,
            'postings' => $postings,
            'events' => $events,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mentorshipSummary(User $user): array
    {
        $query = MentorshipRequest::query()->where('alumni_id', $user->id);

        $latestRequest = (clone $query)
            ->with('student:id,name')
            ->latest($this->requestOrderColumn())
            ->first();

        return [
            'pending_requests' => (clone $query)->where('status', 'pending')->count(),
            'active' => (clone $query)->where('status', 'accepted')->count(),
            'completion_pending' => (clone $query)->where('status', 'completion_pending')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'latest' => $latestRequest === null
                ? null
                : [
                    'id' => (int) $latestRequest->getKey(),
                    'title' => $latestRequest->title ?? $latestRequest->topic,
                    'status' => $latestRequest->status,
                    'student_name' => $latestRequest->student?->name,
                    'href' => route('mentorship.index'),
                ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function postingSummary(User $user): array
    {
        $ownQuery = Posting::query()->where('user_id', $user->id);
        $availableQuery = Posting::query()->where('status', PostingStatus::Approved->value);
        $now = now();
        $expiringCutoff = $now->copy()->addDays(14);

        $latest = (clone $availableQuery)
            ->where(function ($query) use ($now): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', $now);
            })
            ->latest('created_at')
            ->limit(3)
            ->get()
            ->map(fn (Posting $posting): array => [
                'id' => $posting->id,
                'title' => $posting->title,
                'type' => $posting->type,
                'status' => is_string($posting->status) ? $posting->status : $posting->status?->value,
                'expires_at' => $posting->expires_at?->toDateString(),
                'href' => route('postings.show', $posting),
            ])
            ->all();

        return [
            'approved' => (clone $availableQuery)
                ->where(function ($query) use ($now): void {
                    $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', $now);
                })
                ->count(),
            'pending' => (clone $ownQuery)->where('status', PostingStatus::Pending->value)->count(),
            'expired' => (clone $ownQuery)->where('status', PostingStatus::Expired->value)->count(),
            'rejected' => (clone $ownQuery)->where('status', PostingStatus::Rejected->value)->count(),
            'expiring_soon' => (clone $ownQuery)
                ->where('status', PostingStatus::Approved->value)
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [$now, $expiringCutoff])
                ->count(),
            'latest' => $latest,
            'href' => route('alumni.postings.index'),
            'create_href' => route('alumni.postings.create'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function eventSummary(User $user): array
    {
        $events = Event::query()
            ->where('status', EventStatus::Published->value)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->get();

        return [
            'available_upcoming' => $events->count(),
            'next' => $events
                ->take(3)
                ->map(fn (Event $event): array => [
                    'id' => $event->getKey(),
                    'title' => $event->title,
                    'starts_at' => $event->starts_at?->toDateTimeString(),
                    'mode' => is_string($event->mode)
                        ? $event->mode
                        : $event->mode?->value,
                    'location' => $event->location,
                    'href' => route('events.show', $event),
                ])
                ->values()
                ->all(),
            'href' => route('events.index'),
        ];
    }

    /**
     * @param  array<string, mixed>  $mentorship
     * @param  array<string, mixed>  $postings
     * @param  array<string, mixed>  $events
     * @return array<int, array<string, mixed>>
     */
    private function actionItems(User $user, array $mentorship, array $postings, array $events): array
    {
        $items = [];

        if ($user->profileCompletion()['complete'] === false) {
            $items[] = [
                'label' => 'Complete alumni profile',
                'description' => 'Add the required alumni details and photo.',
                'href' => route('profile.edit'),
                'priority' => 'high',
            ];
        }

        if ($mentorship['pending_requests'] > 0) {
            $items[] = [
                'label' => 'Review mentorship requests',
                'description' => $mentorship['pending_requests'].' request waiting for response.',
                'href' => route('mentorship.index'),
                'priority' => 'high',
            ];
        }

        if ($mentorship['completion_pending'] > 0) {
            $items[] = [
                'label' => 'Follow up completion pending',
                'description' => $mentorship['completion_pending'].' mentorship waiting for student confirmation.',
                'href' => route('mentorship.index'),
                'priority' => 'medium',
            ];
        }

        if ($postings['expired'] > 0) {
            $items[] = [
                'label' => 'Renew expired posting',
                'description' => $postings['expired'].' job or internship post can be renewed.',
                'href' => route('alumni.postings.index'),
                'priority' => 'medium',
            ];
        }

        if ($postings['expiring_soon'] > 0) {
            $items[] = [
                'label' => 'Check expiring posting',
                'description' => $postings['expiring_soon'].' approved post expires within 14 days.',
                'href' => route('alumni.postings.index'),
                'priority' => 'medium',
            ];
        }

        if (($events['available_upcoming'] ?? 0) > 0) {
            $items[] = [
                'label' => 'Browse upcoming events',
                'description' => $events['available_upcoming'].' published event available to view.',
                'href' => route('events.index'),
                'priority' => 'low',
            ];
        }

        return array_slice($items, 0, 5);
    }

    private function requestOrderColumn(): string
    {
        if (Schema::hasColumn('mentorship_requests', 'created_at')) {
            return 'created_at';
        }

        if (Schema::hasColumn('mentorship_requests', 'requested_at')) {
            return 'requested_at';
        }

        return Schema::hasColumn('mentorship_requests', 'id') ? 'id' : 'request_id';
    }
}
