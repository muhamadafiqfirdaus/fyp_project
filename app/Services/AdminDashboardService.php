<?php

namespace App\Services;

use App\Enums\EventStatus;
use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\PointsLog;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    /**
     * Assemble the full admin dashboard payload.
     *
     * @return array<string, mixed>
     */
    public function dashboardData(): array
    {
        $userStatusCounts = $this->countsBy(
            User::query(),
            'status',
            array_column(UserStatus::cases(), 'value')
        );
        $userRoleCounts = $this->countsBy(
            User::query(),
            'role',
            array_column(UserRole::cases(), 'value')
        );
        $postingStatusCounts = $this->countsBy(
            Posting::query(),
            'status',
            array_column(PostingStatus::cases(), 'value')
        );
        $eventStatusCounts = $this->countsBy(
            Event::query(),
            'status',
            array_column(EventStatus::cases(), 'value')
        );
        $mentorshipStatusCounts = $this->countsBy(
            MentorshipRequest::query(),
            'status',
            ['pending', 'accepted', 'rejected', 'completion_pending', 'completed']
        );

        $upcomingEvents = Event::query()
            ->where('status', EventStatus::Published->value)
            ->where('starts_at', '>=', now())
            ->count();

        $cappedEvents = Event::query()
            ->where('status', EventStatus::Published->value)
            ->whereNotNull('capacity')
            ->where('capacity', '>', 0)
            ->withCount('registrations')
            ->get();

        $fullEvents = $cappedEvents
            ->filter(fn (Event $event): bool => $event->registrations_count >= $event->capacity)
            ->count();

        $registrationCount = EventRegistration::query()->count();
        $publishedEventCount = $eventStatusCounts[EventStatus::Published->value];

        return [
            'summary' => [
                'pending_users' => $userStatusCounts[UserStatus::Pending->value],
                'pending_postings' => $postingStatusCounts[PostingStatus::Pending->value],
                'upcoming_events' => $upcomingEvents,
                'open_mentorship_requests' => $mentorshipStatusCounts['pending'],
            ],
            'growth' => [
                'new_users' => $this->monthlyGrowth(User::query()),
                'new_postings' => $this->monthlyGrowth(Posting::query()),
                'new_events' => $this->monthlyGrowth(Event::query()),
                'new_mentorship_requests' => $this->monthlyGrowth(MentorshipRequest::query()),
            ],
            'rates' => $this->rates($mentorshipStatusCounts, $postingStatusCounts, $cappedEvents),
            'users' => [
                'total' => User::query()->count(),
                'by_status' => $userStatusCounts,
                'by_role' => $userRoleCounts,
            ],
            'postings' => [
                'total' => Posting::query()->count(),
                'by_status' => $postingStatusCounts,
                'renewed_recently' => Posting::query()
                    ->whereNotNull('renewed_at')
                    ->where('renewed_at', '>=', now()->subDays(30))
                    ->count(),
            ],
            'events' => [
                'total' => Event::query()->count(),
                'by_status' => $eventStatusCounts,
                'upcoming' => $upcomingEvents,
                'registrations' => $registrationCount,
                'full_events' => $fullEvents,
                'average_registrations' => $publishedEventCount > 0
                    ? round($registrationCount / $publishedEventCount, 1)
                    : 0,
            ],
            'mentorship' => [
                'total' => MentorshipRequest::query()->count(),
                'by_status' => $mentorshipStatusCounts,
                'messages' => MentorshipMessage::query()->count(),
            ],
            'engagement' => [
                'total_points' => (int) $this->alumniPointsQuery()->sum('points'),
                'points_today' => (int) $this->alumniPointsQuery()
                    ->whereDate('awarded_on', now()->toDateString())
                    ->sum('points'),
                'points_this_week' => (int) $this->alumniPointsQuery()
                    ->where('awarded_on', '>=', now()->startOfWeek()->toDateString())
                    ->sum('points'),
                'top_contributors' => $this->topContributors(),
                'points_by_action' => $this->pointsByAction(),
                'active_alumni_30d' => $this->activeAlumniLast30Days(),
            ],
            'charts' => [
                'user_registrations' => $this->userRegistrationTrend(),
                'monthly_activity' => $this->monthlyActivityTrend(),
                'engagement_daily' => $this->engagementDailyTrend(),
            ],
            'recent' => [
                'users' => User::query()
                    ->latest()
                    ->limit(5)
                    ->get(['id', 'name', 'email', 'role', 'status', 'created_at'])
                    ->map(fn (User $user): array => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $this->enumValue($user->role),
                        'status' => $this->enumValue($user->status),
                        'created_at' => $user->created_at?->toDateTimeString(),
                    ]),
                'postings' => Posting::query()
                    ->with('user:id,name,company_name')
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(fn (Posting $posting): array => [
                        'id' => $posting->id,
                        'title' => $posting->title,
                        'type' => $posting->type,
                        'status' => $this->enumValue($posting->status),
                        'owner' => $posting->user?->company_name ?? $posting->user?->name,
                        'created_at' => $posting->created_at?->toDateTimeString(),
                    ]),
                'mentorship_requests' => MentorshipRequest::query()
                    ->with(['student:id,name', 'alumni:id,name'])
                    ->latest()
                    ->limit(5)
                    ->get()
                    ->map(fn (MentorshipRequest $request): array => [
                        'id' => $request->getKey(),
                        'title' => $request->title,
                        'status' => $request->status,
                        'student' => $request->student?->name,
                        'alumni' => $request->alumni?->name,
                        'created_at' => $request->created_at?->toDateTimeString(),
                    ]),
            ],
        ];
    }

    /**
     * @param  Builder<Model>  $query
     * @return array{value:int,change_pct:float|null}
     */
    private function monthlyGrowth($query): array
    {
        $currentStart = now()->startOfMonth();
        $previousStart = now()->subMonthNoOverflow()->startOfMonth();

        $current = (clone $query)->where('created_at', '>=', $currentStart)->count();
        $previous = (clone $query)
            ->where('created_at', '>=', $previousStart)
            ->where('created_at', '<', $currentStart)
            ->count();

        return [
            'value' => $current,
            'change_pct' => $previous > 0
                ? (float) round(($current - $previous) / $previous * 100, 1)
                : null,
        ];
    }

    /**
     * @return array<int, array{label:string,total:int,student:int,alumni:int,employer:int,admin:int}>
     */
    private function userRegistrationTrend(int $months = 6): array
    {
        $start = now()
            ->startOfMonth()
            ->subMonths(max($months - 1, 0));

        $series = collect(range(0, $months - 1))
            ->mapWithKeys(function (int $offset) use ($start): array {
                $month = $start->copy()->addMonths($offset);

                return [
                    $month->format('Y-m') => [
                        'label' => $month->format('M Y'),
                        'total' => 0,
                        UserRole::Student->value => 0,
                        UserRole::Alumni->value => 0,
                        UserRole::Employer->value => 0,
                        UserRole::Admin->value => 0,
                    ],
                ];
            });

        User::query()
            ->where('created_at', '>=', $start)
            ->get(['role', 'created_at'])
            ->each(function (User $user) use (&$series): void {
                $key = $user->created_at?->format('Y-m');
                $role = $this->enumValue($user->role);

                if ($key === null || $role === null || ! $series->has($key)) {
                    return;
                }

                $month = $series->get($key);
                $month['total']++;

                if (array_key_exists($role, $month)) {
                    $month[$role]++;
                }

                $series->put($key, $month);
            });

        return $series->values()->all();
    }

    /**
     * @return array<int, array{label:string,postings:int,events:int,mentorship_requests:int}>
     */
    private function monthlyActivityTrend(int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths(max($months - 1, 0));

        $series = collect(range(0, $months - 1))
            ->mapWithKeys(function (int $offset) use ($start): array {
                $month = $start->copy()->addMonths($offset);

                return [
                    $month->format('Y-m') => [
                        'label' => $month->format('M Y'),
                        'postings' => 0,
                        'events' => 0,
                        'mentorship_requests' => 0,
                    ],
                ];
            });

        $buckets = [
            'postings' => Posting::query(),
            'events' => Event::query(),
            'mentorship_requests' => MentorshipRequest::query(),
        ];

        foreach ($buckets as $key => $query) {
            $query
                ->where('created_at', '>=', $start)
                ->get(['created_at'])
                ->each(function (Model $model) use (&$series, $key): void {
                    $monthKey = $model->created_at?->format('Y-m');

                    if ($monthKey === null || ! $series->has($monthKey)) {
                        return;
                    }

                    $month = $series->get($monthKey);
                    $month[$key]++;
                    $series->put($monthKey, $month);
                });
        }

        return $series->values()->all();
    }

    /**
     * @param  Builder<Model>  $query
     * @param  array<int, string>  $keys
     * @return array<string, int>
     */
    private function countsBy($query, string $column, array $keys): array
    {
        $counts = array_fill_keys($keys, 0);

        $query
            ->select($column)
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy($column)
            ->pluck('aggregate', $column)
            ->each(function (int $count, string $key) use (&$counts): void {
                $counts[$key] = $count;
            });

        return $counts;
    }

    /**
     * @return array<int, array{id:int|null,name:string,email:string|null,role:string|null,total_points:int}>
     */
    private function topContributors(): array
    {
        return $this->alumniPointsQuery()
            ->select('user_id')
            ->selectRaw('SUM(points) as total_points')
            ->with('user:id,name,email,role')
            ->groupBy('user_id')
            ->orderByDesc(DB::raw('SUM(points)'))
            ->limit(5)
            ->get()
            ->map(fn (PointsLog $pointsLog): array => [
                'id' => $pointsLog->user?->id,
                'name' => $pointsLog->user?->name ?? 'Deleted user',
                'email' => $pointsLog->user?->email,
                'role' => $pointsLog->user ? $this->enumValue($pointsLog->user->role) : null,
                'total_points' => (int) $pointsLog->total_points,
            ])
            ->all();
    }

    /**
     * @return array<int, array{label:string,points:int}>
     */
    private function engagementDailyTrend(int $days = 30): array
    {
        $start = now()->subDays(max($days - 1, 0))->startOfDay();

        $series = collect(range(0, $days - 1))
            ->mapWithKeys(function (int $offset) use ($start): array {
                $day = $start->copy()->addDays($offset);

                return [
                    $day->toDateString() => [
                        'label' => $day->format('M d'),
                        'points' => 0,
                    ],
                ];
            });

        $this->alumniPointsQuery()
            ->where('awarded_on', '>=', $start->toDateString())
            ->select('awarded_on')
            ->selectRaw('SUM(points) as total_points')
            ->groupBy('awarded_on')
            ->get()
            ->each(function (PointsLog $pointsLog) use (&$series): void {
                $key = $pointsLog->awarded_on instanceof \DateTimeInterface
                    ? $pointsLog->awarded_on->format('Y-m-d')
                    : (string) $pointsLog->awarded_on;

                if (! $series->has($key)) {
                    return;
                }

                $day = $series->get($key);
                $day['points'] = (int) $pointsLog->total_points;
                $series->put($key, $day);
            });

        return $series->values()->all();
    }

    /**
     * @return array<int, array{action:string,points:int}>
     */
    private function pointsByAction(): array
    {
        return $this->alumniPointsQuery()
            ->select('action')
            ->selectRaw('SUM(points) as total_points')
            ->groupBy('action')
            ->orderByDesc(DB::raw('SUM(points)'))
            ->get()
            ->map(fn (PointsLog $pointsLog): array => [
                'action' => (string) $pointsLog->action,
                'points' => (int) $pointsLog->total_points,
            ])
            ->all();
    }

    private function activeAlumniLast30Days(): int
    {
        return $this->alumniPointsQuery()
            ->where('awarded_on', '>=', now()->subDays(29)->toDateString())
            ->distinct('user_id')
            ->count('user_id');
    }

    /**
     * Engagement analytics currently apply to alumni only.
     *
     * @return Builder<PointsLog>
     */
    private function alumniPointsQuery()
    {
        return PointsLog::query()
            ->whereHas('user', function ($query): void {
                $query->where('role', UserRole::Alumni->value);
            });
    }

    private function percentage(int|float $numerator, int|float $denominator): ?float
    {
        if ($denominator <= 0) {
            return null;
        }

        return round($numerator / $denominator * 100, 1);
    }

    /**
     * @param  array<string, int>  $mentorshipStatusCounts
     * @param  array<string, int>  $postingStatusCounts
     * @param  Collection<int, Event>  $cappedEvents
     * @return array{mentorship_acceptance:float|null,posting_approval:float|null,event_fill:float|null,email_verification:float|null}
     */
    private function rates(array $mentorshipStatusCounts, array $postingStatusCounts, Collection $cappedEvents): array
    {
        $mentorshipDecided = array_sum($mentorshipStatusCounts) - $mentorshipStatusCounts['pending'];
        $mentorshipAccepted = $mentorshipStatusCounts['accepted']
            + $mentorshipStatusCounts['completion_pending']
            + $mentorshipStatusCounts['completed'];

        $postingDecided = $postingStatusCounts[PostingStatus::Approved->value]
            + $postingStatusCounts[PostingStatus::Rejected->value];

        return [
            'mentorship_acceptance' => $this->percentage($mentorshipAccepted, $mentorshipDecided),
            'posting_approval' => $this->percentage($postingStatusCounts[PostingStatus::Approved->value], $postingDecided),
            'event_fill' => $this->percentage(
                $cappedEvents->sum('registrations_count'),
                (int) $cappedEvents->sum('capacity'),
            ),
            'email_verification' => $this->percentage(
                User::query()->whereNotNull('email_verified_at')->count(),
                User::query()->count(),
            ),
        ];
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        return $value === null ? null : (string) $value;
    }
}
