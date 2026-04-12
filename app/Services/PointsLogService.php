<?php

namespace App\Services;

use App\Models\PointsLog;
use App\Models\User;
use Carbon\CarbonImmutable;

class PointsLogService
{
    /**
     * Award points at most once per day for a user/action/context combination.
     */
    public function awardOncePerDay(
        User $user,
        int $points,
        string $action,
        ?string $contextKey = null,
        ?string $description = null
    ): void {
        $today = CarbonImmutable::now()->toDateString();

        PointsLog::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'action' => $action,
                'context_key' => $contextKey,
                'awarded_on' => $today,
            ],
            [
                'points' => $points,
                'description' => $description,
            ]
        );
    }
}
