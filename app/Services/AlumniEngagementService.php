<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\PointsLog;
use App\Models\User;
use App\Support\ProfileImages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class AlumniEngagementService
{
    /**
     * Build the alumni engagement summary shown on the user dashboard.
     *
     * @return array{
     *     total_points:int,
     *     points_today:int,
     *     points_this_month:int,
     *     recent:array<int,array{points:int,description:string|null,awarded_on:string|null}>,
     *     rules:array<int,array{label:string,points:int,description:string}>,
     *     leaderboard:array<int,array{id:int|null,name:string,company:string|null,profile_photo_url:string,total_points:int,rank:int}>,
     *     current_user_rank:int|null,
     *     level:array<string,mixed>,
     *     engagement_href:string
     * }
     */
    public function dashboardSummary(User $user): array
    {
        $pointsQuery = PointsLog::query()->where('user_id', $user->id);
        $totalPoints = (int) (clone $pointsQuery)->sum('points');

        return [
            'total_points' => $totalPoints,
            'points_today' => (int) (clone $pointsQuery)
                ->whereDate('awarded_on', now()->toDateString())
                ->sum('points'),
            'points_this_month' => (int) (clone $pointsQuery)
                ->whereBetween('awarded_on', [
                    now()->startOfMonth()->toDateString(),
                    now()->endOfMonth()->toDateString(),
                ])
                ->sum('points'),
            'recent' => (clone $pointsQuery)
                ->latest('awarded_on')
                ->latest('created_at')
                ->limit(5)
                ->get(['points', 'description', 'awarded_on'])
                ->map(fn (PointsLog $log): array => [
                    'points' => (int) $log->points,
                    'description' => $log->description,
                    'awarded_on' => $log->awarded_on,
                ])
                ->all(),
            'rules' => $this->rules(),
            'leaderboard' => $this->leaderboard(),
            'current_user_rank' => $this->rankFor($user),
            'level' => $this->levelFor($totalPoints),
            'engagement_href' => route('alumni.engagement'),
        ];
    }

    /**
     * Build the full alumni engagement page payload.
     *
     * @return array<string, mixed>
     */
    public function engagementSummary(User $user): array
    {
        $summary = $this->dashboardSummary($user);

        return [
            'summary' => [
                'total_points' => $summary['total_points'],
                'points_today' => $summary['points_today'],
                'points_this_month' => $summary['points_this_month'],
            ],
            'level' => $summary['level'],
            'recent' => $this->recentLogs($user, 10),
            'rules' => $this->rules(),
            'leaderboard' => $this->leaderboard(),
            'current_user_rank' => $this->rankFor($user),
        ];
    }

    /**
     * Build the student-facing alumni engagement leaderboard.
     *
     * @return array<int,array{id:int|null,name:string,company:string|null,job_title:string|null,profile_photo_url:string,total_points:int,rank:int,show_url:string|null}>
     */
    public function studentLeaderboard(int $limit = 5): array
    {
        return $this->alumniPointsQuery()
            ->whereHas('user', function (Builder $query): void {
                $query->where('status', UserStatus::Active->value);
            })
            ->select('user_id')
            ->selectRaw('SUM(points) as total_points')
            ->with([
                'user:id,name,role,status',
                'user.alumniProfile:profile_id,user_id,current_company,company,job_title,profile_photo_path',
            ])
            ->groupBy('user_id')
            ->orderByDesc(DB::raw('SUM(points)'))
            ->limit($limit)
            ->get()
            ->values()
            ->map(function (PointsLog $pointsLog, int $index): array {
                $user = $pointsLog->user;
                $profile = $user?->alumniProfile;

                return [
                    'id' => $user?->id,
                    'name' => $user?->name ?? 'Deleted user',
                    'company' => $profile?->current_company ?? $profile?->company,
                    'job_title' => $profile?->job_title,
                    'profile_photo_url' => ProfileImages::url($profile?->profile_photo_path),
                    'total_points' => (int) $pointsLog->total_points,
                    'rank' => $index + 1,
                    'show_url' => $user === null
                        ? null
                        : route('alumni-directory.show', $user),
                ];
            })
            ->all();
    }

    /**
     * @return array<int,array{label:string,points:int,description:string}>
     */
    public function rules(): array
    {
        return [
            [
                'label' => 'Complete alumni profile',
                'points' => 20,
                'description' => 'Fill required alumni profile details and add a profile photo.',
            ],
            [
                'label' => 'Accept mentorship request',
                'points' => 10,
                'description' => 'Accept a pending request from a student.',
            ],
            [
                'label' => 'Complete mentorship',
                'points' => 25,
                'description' => 'Request completion, then student confirms the mentorship is done.',
            ],
            [
                'label' => 'Approved job or internship',
                'points' => 15,
                'description' => 'Submit a job or internship that admin approves.',
            ],
        ];
    }

    /**
     * @return array<int,array{key:string,name:string,min_points:int}>
     */
    public function levels(): array
    {
        return [
            [
                'key' => 'bronze_contributor',
                'name' => 'Bronze Contributor',
                'min_points' => 0,
            ],
            [
                'key' => 'silver_contributor',
                'name' => 'Silver Contributor',
                'min_points' => 50,
            ],
            [
                'key' => 'gold_contributor',
                'name' => 'Gold Contributor',
                'min_points' => 150,
            ],
            [
                'key' => 'platinum_mentor',
                'name' => 'Platinum Mentor',
                'min_points' => 300,
            ],
        ];
    }

    /**
     * Find a level entry by stable key.
     *
     * @return array{key:string,name:string,min_points:int}|null
     */
    public function findLevel(string $key): ?array
    {
        foreach ($this->levels() as $level) {
            if ($level['key'] === $key) {
                return $level;
            }
        }

        return null;
    }

    /**
     * Resolve the alumni's current level entry from their cumulative points.
     *
     * @return array{key:string,name:string,min_points:int}
     */
    public function currentLevelFor(User $user): array
    {
        $totalPoints = (int) PointsLog::query()
            ->where('user_id', $user->id)
            ->sum('points');

        return $this->levelFor($totalPoints)['current'];
    }

    /**
     * @return array<string, mixed>
     */
    private function levelFor(int $totalPoints): array
    {
        $levels = $this->levels();
        $current = $levels[0];
        $next = null;

        foreach ($levels as $level) {
            if ($totalPoints >= $level['min_points']) {
                $current = $level;

                continue;
            }

            $next = $level;
            break;
        }

        $currentMin = $current['min_points'];
        $nextMin = $next['min_points'] ?? $currentMin;
        $pointsIntoLevel = max($totalPoints - $currentMin, 0);
        $levelRange = max($nextMin - $currentMin, 1);
        $pointsToNext = $next === null ? 0 : max($nextMin - $totalPoints, 0);

        return [
            'current' => $current,
            'next' => $next,
            'progress' => [
                'percentage' => $next === null
                    ? 100
                    : min(100, (int) floor(($pointsIntoLevel / $levelRange) * 100)),
                'points_to_next' => $pointsToNext,
                'current_points' => $totalPoints,
                'next_points' => $nextMin,
            ],
        ];
    }

    /**
     * @return array<int,array{points:int,action:string,description:string|null,awarded_on:string|null}>
     */
    private function recentLogs(User $user, int $limit): array
    {
        return PointsLog::query()
            ->where('user_id', $user->id)
            ->latest('awarded_on')
            ->latest('created_at')
            ->limit($limit)
            ->get(['points', 'action', 'description', 'awarded_on'])
            ->map(fn (PointsLog $log): array => [
                'points' => (int) $log->points,
                'action' => $log->action,
                'description' => $log->description,
                'awarded_on' => $log->awarded_on,
            ])
            ->all();
    }

    /**
     * @return array<int,array{id:int|null,name:string,company:string|null,profile_photo_url:string,total_points:int,rank:int}>
     */
    private function leaderboard(): array
    {
        return $this->alumniPointsQuery()
            ->select('user_id')
            ->selectRaw('SUM(points) as total_points')
            ->with([
                'user:id,name,role',
                'user.alumniProfile:profile_id,user_id,current_company,company,profile_photo_path',
            ])
            ->groupBy('user_id')
            ->orderByDesc(DB::raw('SUM(points)'))
            ->limit(10)
            ->get()
            ->values()
            ->map(fn (PointsLog $pointsLog, int $index): array => [
                'id' => $pointsLog->user?->id,
                'name' => $pointsLog->user?->name ?? 'Deleted user',
                'company' => $pointsLog->user?->alumniProfile?->current_company
                    ?? $pointsLog->user?->alumniProfile?->company,
                'profile_photo_url' => ProfileImages::url(
                    $pointsLog->user?->alumniProfile?->profile_photo_path
                ),
                'total_points' => (int) $pointsLog->total_points,
                'rank' => $index + 1,
            ])
            ->all();
    }

    private function rankFor(User $user): ?int
    {
        $rankedUserIds = $this->alumniPointsQuery()
            ->select('user_id')
            ->selectRaw('SUM(points) as total_points')
            ->groupBy('user_id')
            ->orderByDesc(DB::raw('SUM(points)'))
            ->pluck('user_id')
            ->values();

        $rankIndex = $rankedUserIds->search($user->id);

        return $rankIndex === false ? null : $rankIndex + 1;
    }

    /**
     * @return Builder<PointsLog>
     */
    private function alumniPointsQuery(): Builder
    {
        return PointsLog::query()
            ->whereHas('user', function (Builder $query): void {
                $query->where('role', UserRole::Alumni->value);
            });
    }
}
