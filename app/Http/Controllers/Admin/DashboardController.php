<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\PointsLog;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the admin analytics dashboard.
     */
    public function __invoke(): Response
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

        $fullEvents = Event::query()
            ->where('status', EventStatus::Published->value)
            ->whereNotNull('capacity')
            ->where('capacity', '>', 0)
            ->withCount('registrations')
            ->get()
            ->filter(fn (Event $event): bool => $event->registrations_count >= $event->capacity)
            ->count();

        $registrationCount = EventRegistration::query()->count();
        $publishedEventCount = $eventStatusCounts[EventStatus::Published->value];

        return Inertia::render('admin/Dashboard', [
            'summary' => [
                'pending_users' => $userStatusCounts[UserStatus::Pending->value],
                'pending_postings' => $postingStatusCounts[PostingStatus::Pending->value],
                'upcoming_events' => $upcomingEvents,
                'open_mentorship_requests' => $mentorshipStatusCounts['pending'],
            ],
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
            ],
            'charts' => [
                'user_registrations' => $this->userRegistrationTrend(),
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
        ]);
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

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        return $value === null ? null : (string) $value;
    }
}
