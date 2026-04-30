<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        if ($user !== null) {
            $user->loadMissing(['studentProfile', 'alumniProfile', 'employerProfile']);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user
                    ? array_merge($user->toArray(), [
                        'avatar' => $this->avatarUrl($user),
                        'profile_completion' => $user->profileCompletion(),
                    ])
                    : null,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    private function avatarUrl(mixed $user): ?string
    {
        $profilePhotoPath = $user->studentProfile?->profile_photo_path
            ?? $user->alumniProfile?->profile_photo_path
            ?? $user->employerProfile?->profile_photo_path
            ?? $user->company_logo_path;

        return $profilePhotoPath
            ? Storage::disk('public')->url($profilePhotoPath)
            : null;
    }
}
