<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\MentorshipRequest;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class StudentDashboardService
{
    /**
     * Build the student-specific dashboard summary.
     *
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $user->loadMissing('studentProfile');

        $mentorship = $this->mentorshipSummary($user);
        $mentors = $this->mentorSummary();
        $postings = $this->postingSummary();
        $events = $this->eventSummary();

        return [
            'profile' => [
                'completion' => $user->profileCompletion(),
                'student_id' => $user->studentProfile?->student_id,
                'faculty' => $user->studentProfile?->faculty,
                'program' => $user->studentProfile?->program,
            ],
            'action_items' => $this->actionItems($user, $mentorship, $mentors, $postings, $events),
            'mentorship' => $mentorship,
            'mentors' => $mentors,
            'postings' => $postings,
            'events' => $events,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mentorshipSummary(User $user): array
    {
        $query = MentorshipRequest::query()->where('student_id', $user->id);

        $latestRequest = (clone $query)
            ->with('alumni:id,name')
            ->latest($this->requestOrderColumn())
            ->first();

        return [
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'active' => (clone $query)->where('status', 'accepted')->count(),
            'completion_pending' => (clone $query)->where('status', 'completion_pending')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'latest' => $latestRequest === null
                ? null
                : [
                    'id' => (int) $latestRequest->getKey(),
                    'title' => $latestRequest->title ?? $latestRequest->topic,
                    'status' => $latestRequest->status,
                    'alumni_name' => $latestRequest->alumni?->name,
                    'href' => route('mentorship.index'),
                ],
            'href' => route('mentorship.index'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mentorSummary(): array
    {
        $query = $this->availableMentorQuery();

        $featured = (clone $query)
            ->orderBy('name')
            ->limit(3)
            ->get()
            ->map(fn (User $alumni): array => [
                'id' => $alumni->id,
                'name' => $alumni->name,
                'job_title' => $alumni->alumniProfile?->job_title,
                'company' => $alumni->alumniProfile?->current_company ?? $alumni->alumniProfile?->company,
                'industry' => $alumni->alumniProfile?->industry,
                'href' => route('alumni-directory.show', $alumni),
            ])
            ->all();

        return [
            'available' => (clone $query)->count(),
            'featured' => $featured,
            'href' => route('alumni-directory.index', ['mentorship' => '1']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function postingSummary(): array
    {
        $baseQuery = Posting::query()
            ->where('status', PostingStatus::Approved->value)
            ->where(function (Builder $query): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });

        $latest = (clone $baseQuery)
            ->with([
                'user:id,name,company_name',
                'user.alumniProfile:profile_id,user_id,current_company,company',
            ])
            ->latest('created_at')
            ->limit(3)
            ->get()
            ->map(fn (Posting $posting): array => [
                'id' => $posting->id,
                'title' => $posting->title,
                'type' => $posting->type,
                'company_name' => $posting->user?->company_name
                    ?? $posting->user?->alumniProfile?->current_company
                    ?? $posting->user?->alumniProfile?->company
                    ?? $posting->user?->name,
                'location' => $posting->location,
                'expires_at' => $posting->expires_at?->toDateString(),
                'href' => route('postings.show', $posting),
            ])
            ->all();

        return [
            'available' => (clone $baseQuery)->count(),
            'latest' => $latest,
            'href' => route('postings.index'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function eventSummary(): array
    {
        $baseQuery = Event::query()
            ->where('status', EventStatus::Published->value)
            ->where('starts_at', '>=', now());

        $nextEvents = (clone $baseQuery)
            ->oldest('starts_at')
            ->limit(3)
            ->get()
            ->map(fn (Event $event): array => [
                'id' => $event->getKey(),
                'title' => $event->title,
                'starts_at' => $event->starts_at?->toDateTimeString(),
                'mode' => is_string($event->mode) ? $event->mode : $event->mode?->value,
                'location' => $event->location,
                'href' => route('events.show', $event),
            ])
            ->all();

        return [
            'available_upcoming' => (clone $baseQuery)->count(),
            'next' => $nextEvents,
            'href' => route('events.index'),
        ];
    }

    /**
     * @param  array<string, mixed>  $mentorship
     * @param  array<string, mixed>  $mentors
     * @param  array<string, mixed>  $postings
     * @param  array<string, mixed>  $events
     * @return array<int, array<string, mixed>>
     */
    private function actionItems(
        User $user,
        array $mentorship,
        array $mentors,
        array $postings,
        array $events
    ): array {
        $items = [];

        if ($user->profileCompletion()['complete'] === false) {
            $items[] = [
                'label' => 'Complete student profile',
                'description' => 'Add your student details and photo before requesting mentorship.',
                'href' => route('profile.edit'),
                'priority' => 'high',
            ];
        }

        if ($mentorship['completion_pending'] > 0) {
            $items[] = [
                'label' => 'Confirm mentorship completion',
                'description' => $mentorship['completion_pending'].' mentorship waiting for confirmation.',
                'href' => route('mentorship.index'),
                'priority' => 'high',
            ];
        }

        if ($mentorship['active'] > 0) {
            $items[] = [
                'label' => 'Continue active mentorship',
                'description' => $mentorship['active'].' accepted mentorship in progress.',
                'href' => route('mentorship.index'),
                'priority' => 'medium',
            ];
        }

        if ($mentorship['pending'] === 0 && $mentorship['active'] === 0 && $mentors['available'] > 0) {
            $items[] = [
                'label' => 'Find a mentor',
                'description' => $mentors['available'].' alumni currently open to mentorship.',
                'href' => route('alumni-directory.index', ['mentorship' => '1']),
                'priority' => 'medium',
            ];
        }

        if ($postings['available'] > 0) {
            $items[] = [
                'label' => 'Review latest opportunities',
                'description' => $postings['available'].' approved jobs and internships are open.',
                'href' => route('postings.index'),
                'priority' => 'low',
            ];
        }

        if ($events['available_upcoming'] > 0) {
            $items[] = [
                'label' => 'Browse upcoming events',
                'description' => $events['available_upcoming'].' published event available to view.',
                'href' => route('events.index'),
                'priority' => 'low',
            ];
        }

        return array_slice($items, 0, 5);
    }

    /**
     * @return Builder<User>
     */
    private function availableMentorQuery(): Builder
    {
        $query = User::query()
            ->where('role', UserRole::Alumni->value)
            ->where('status', UserStatus::Active->value)
            ->with('alumniProfile')
            ->whereHas('alumniProfile');

        if (Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship')) {
            $query->whereHas('alumniProfile', function (Builder $profileQuery): void {
                $profileQuery->where('is_open_to_mentorship', true);
            });
        }

        return $query;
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
