<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\PointsLog;
use App\Models\User;
use App\Notifications\EngagementLevelUp;
use Carbon\CarbonImmutable;

class PointsLogService
{
    public function __construct(
        private readonly AlumniEngagementService $engagementService = new AlumniEngagementService
    ) {}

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

        $log = PointsLog::query()->firstOrCreate(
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

        if ($log->wasRecentlyCreated) {
            $this->detectLevelUp($user);
        }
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

        $log = PointsLog::query()->firstOrCreate(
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

        if ($log->wasRecentlyCreated) {
            $this->detectLevelUp($user);
        }
    }

    /**
     * After a points row was inserted, persist the alumni's highest reached
     * level and dispatch a notification when they cross into a new level.
     */
    private function detectLevelUp(User $user): void
    {
        $user->loadMissing('alumniProfile');
        $profile = $user->alumniProfile;

        if ($profile === null) {
            return;
        }

        $newLevel = $this->engagementService->currentLevelFor($user);

        $storedKey = $profile->highest_level_key;
        $storedLevel = $storedKey !== null
            ? $this->engagementService->findLevel($storedKey)
            : null;

        // Bootstrap: never recorded before. Set silently, do not notify.
        if ($storedLevel === null) {
            $profile->forceFill(['highest_level_key' => $newLevel['key']])->save();

            return;
        }

        if ($newLevel['min_points'] > $storedLevel['min_points']) {
            $profile->forceFill(['highest_level_key' => $newLevel['key']])->save();
            $user->notify(new EngagementLevelUp($newLevel));
        }
    }

    /**
     * Only alumni can receive engagement points.
     */
    private function canReceivePoints(User $user): bool
    {
        return $user->roleValue() === UserRole::Alumni->value;
    }
}
