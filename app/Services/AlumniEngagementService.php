<?php

namespace App\Services;

use App\Models\PointsLog;
use App\Models\User;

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
     *     rules:array<int,array{label:string,points:int,description:string}>
     * }
     */
    public function dashboardSummary(User $user): array
    {
        $pointsQuery = PointsLog::query()->where('user_id', $user->id);

        return [
            'total_points' => (int) (clone $pointsQuery)->sum('points'),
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
        ];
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
}
