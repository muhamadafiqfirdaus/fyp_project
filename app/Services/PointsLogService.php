<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\PointsLog;
use App\Models\User;
use Carbon\CarbonImmutable;

class PointsLogService
{
    /**
     * Award points once for a user/action/context combination.
     */
    public function awardOnce(
        User $user,
        int $points,
        string $action,
        ?string $contextKey = null,
        ?string $description = null
    ): void {
        if (! $this->canReceivePoints($user)) {
            return;
        }

        PointsLog::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'action' => $action,
                'context_key' => $contextKey,
            ],
            [
                'points' => $points,
                'awarded_on' => CarbonImmutable::now()->toDateString(),
                'description' => $description,
            ]
        );
    }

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
        if (! $this->canReceivePoints($user)) {
            return;
        }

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

    /**
     * Only alumni can receive engagement points.
     */
    private function canReceivePoints(User $user): bool
    {
        return $this->roleValue($user) === UserRole::Alumni->value;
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
