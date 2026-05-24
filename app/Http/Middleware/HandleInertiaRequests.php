<?php

namespace App\Http\Middleware;

use App\Models\AlumniProfile;
use App\Models\EmployerProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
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

        if ($user instanceof User) {
            $user->loadMissing(['studentProfile', 'alumniProfile', 'employerProfile']);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user instanceof User ? $this->sharedUser($user) : null,
            ],
            'notifications' => $user instanceof User ? $this->sharedNotifications($user) : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Return only the user fields the frontend needs globally.
     *
     * @return array<string, mixed>
     */
    private function sharedUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'email_verified_at' => $user->email_verified_at?->toDateTimeString(),
            'role' => $user->roleValue(),
            'status' => $user->statusValue(),
            'graduation_year' => $user->graduation_year,
            'company_name' => $user->company_name,
            'company_logo_path' => $user->company_logo_path,
            'avatar' => $this->avatarUrl($user),
            'profile_completion' => $user->profileCompletion(),
            'student_profile' => $this->studentProfileData($user->studentProfile),
            'alumni_profile' => $this->alumniProfileData($user->alumniProfile),
            'employer_profile' => $this->employerProfileData($user->employerProfile),
            'created_at' => $user->created_at?->toDateTimeString(),
            'updated_at' => $user->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function studentProfileData(?StudentProfile $profile): ?array
    {
        if ($profile === null) {
            return null;
        }

        return [
            'student_id' => $profile->student_id,
            'faculty' => $profile->faculty,
            'program' => $profile->program,
            'bio' => $profile->bio,
            'linkedin_url' => $profile->linkedin_url,
            'profile_photo_path' => $profile->profile_photo_path,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function alumniProfileData(?AlumniProfile $profile): ?array
    {
        if ($profile === null) {
            return null;
        }

        return [
            'current_company' => $profile->current_company,
            'job_title' => $profile->job_title,
            'industry' => $profile->industry,
            'skills' => $this->profileSkills($profile->skills),
            'location' => $profile->location,
            'bio' => $profile->bio,
            'linkedin_url' => $profile->linkedin_url,
            'profile_photo_path' => $profile->profile_photo_path,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function employerProfileData(?EmployerProfile $profile): ?array
    {
        if ($profile === null) {
            return null;
        }

        return [
            'company_website' => $profile->company_website,
            'industry' => $profile->industry,
            'company_size' => $profile->company_size,
            'company_description' => $profile->company_description,
            'profile_photo_path' => $profile->profile_photo_path,
        ];
    }

    private function avatarUrl(User $user): ?string
    {
        $profilePhotoPath = $user->studentProfile?->profile_photo_path
            ?? $user->alumniProfile?->profile_photo_path
            ?? $user->employerProfile?->profile_photo_path
            ?? $user->company_logo_path;

        return $profilePhotoPath
            ? Storage::disk('public')->url($profilePhotoPath)
            : null;
    }

    /**
     * @return list<string>
     */
    private function profileSkills(mixed $skills): array
    {
        if (! is_array($skills)) {
            return [];
        }

        return array_values(array_filter(
            $skills,
            fn (mixed $skill): bool => is_string($skill) && trim($skill) !== ''
        ));
    }

    /**
     * Build the notifications payload shared on every Inertia request.
     *
     * @return array{unread_count:int, recent:list<array<string, mixed>>}
     */
    private function sharedNotifications(User $user): array
    {
        $recent = $user->notifications()
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'type' => $notification->type,
                'data' => $notification->data,
                'read_at' => $notification->read_at?->toIso8601String(),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'recent' => $recent,
        ];
    }
}
