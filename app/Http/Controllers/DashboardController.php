<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\PointsLog;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the authenticated dashboard.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'engagement' => $this->roleValue($user) === UserRole::Alumni->value
                ? $this->alumniEngagement($user)
                : null,
        ]);
    }

    /**
     * @return array{
     *     total_points:int,
     *     points_today:int,
     *     recent:array<int,array{points:int,description:string|null,awarded_on:string|null}>,
     *     rules:array<int,array{label:string,points:int,description:string}>
     * }
     */
    private function alumniEngagement(User $user): array
    {
        $pointsQuery = PointsLog::query()->where('user_id', $user->id);

        return [
            'total_points' => (int) (clone $pointsQuery)->sum('points'),
            'points_today' => (int) (clone $pointsQuery)
                ->whereDate('awarded_on', now()->toDateString())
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
            'rules' => [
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
            ],
        ];
    }

    /**
     * Resolve the role as a string value regardless of enum casting state.
     */
    private function roleValue(User $user): string
    {
        if ($user->role instanceof UserRole) {
            return $user->role->value;
        }

        return (string) $user->role;
    }
}
