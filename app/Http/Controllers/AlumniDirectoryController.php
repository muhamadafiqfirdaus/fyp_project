<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\PointsLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AlumniDirectoryController extends Controller
{
    /**
     * Display alumni directory with search and filters.
     */
    public function index(Request $request, PointsLogService $pointsLogService): Response
    {
        $filters = [
            'search' => trim((string) $request->string('search')),
            'faculty' => trim((string) $request->string('faculty')),
            'year' => trim((string) $request->string('year')),
            'mentorship' => trim((string) $request->string('mentorship')),
        ];

        $query = User::query()
            ->where('role', UserRole::Alumni->value)
            ->where('status', UserStatus::Active->value)
            ->with('alumniProfile');

        $hasMentorshipColumn = Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship');

        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(function ($builder) use ($search): void {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereHas('alumniProfile', function ($profileQuery) use ($search): void {
                        $profileQuery
                            ->where('current_company', 'like', "%{$search}%")
                            ->orWhere('company', 'like', "%{$search}%")
                            ->orWhere('industry', 'like', "%{$search}%");
                    });
            });
        }

        if ($filters['faculty'] !== '') {
            $query->whereHas('alumniProfile', function ($profileQuery) use ($filters): void {
                $profileQuery->where('faculty', $filters['faculty']);
            });
        }

        if ($filters['year'] !== '') {
            $year = (int) $filters['year'];

            if ($year > 0) {
                $query->where(function ($builder) use ($year): void {
                    $builder
                        ->where('graduation_year', $year)
                        ->orWhereHas('alumniProfile', function ($profileQuery) use ($year): void {
                            $profileQuery->where('grad_year', $year);
                        });
                });
            }
        }

        if ($filters['mentorship'] === '1' && $hasMentorshipColumn) {
            $query->whereHas('alumniProfile', function ($profileQuery): void {
                $profileQuery->where('is_open_to_mentorship', true);
            });
        }

        $alumni = $query
            ->orderBy('name')
            ->paginate(9)
            ->withQueryString();

        $alumni->setCollection($alumni->getCollection()->map(function (User $alumniUser) use ($hasMentorshipColumn): array {
            $profile = $alumniUser->alumniProfile;
            $graduationYear = $alumniUser->graduation_year;

            if ($graduationYear === null && $profile?->grad_year !== null) {
                $graduationYear = (int) $profile->grad_year;
            }

            $profilePhotoPath = $profile?->profile_photo_path;

            return [
                'id' => $alumniUser->id,
                'name' => $alumniUser->name,
                'first_name' => $alumniUser->first_name,
                'last_name' => $alumniUser->last_name,
                'faculty' => $profile?->faculty,
                'industry' => $profile?->industry,
                'job_title' => $profile?->job_title,
                'company' => $profile?->current_company ?? $profile?->company,
                'graduation_year' => $graduationYear,
                'is_open_to_mentorship' => $hasMentorshipColumn
                    ? (bool) ($profile?->is_open_to_mentorship ?? false)
                    : true,
                'profile_photo_url' => $profilePhotoPath ? Storage::disk('public')->url($profilePhotoPath) : null,
                'show_url' => route('alumni-directory.show', $alumniUser),
            ];
        }));

        $requestUser = $request->user();
        if ($requestUser !== null) {
            $pointsLogService->awardOncePerDay(
                user: $requestUser,
                points: 1,
                action: 'alumni_directory_view',
                contextKey: 'directory',
                description: 'Viewed alumni directory'
            );
        }

        return Inertia::render('alumni/Directory', [
            'alumni' => [
                'data' => $alumni->items(),
                'current_page' => $alumni->currentPage(),
                'last_page' => $alumni->lastPage(),
                'per_page' => $alumni->perPage(),
                'total' => $alumni->total(),
                'prev_page_url' => $alumni->previousPageUrl(),
                'next_page_url' => $alumni->nextPageUrl(),
            ],
            'filters' => $filters,
        ]);
    }

    /**
     * Display a public alumni profile.
     */
    public function show(Request $request, User $user, PointsLogService $pointsLogService): Response
    {
        $role = is_string($user->role) ? $user->role : $user->role->value;
        $status = is_string($user->status) ? $user->status : $user->status->value;

        abort_unless(
            $role === UserRole::Alumni->value && $status === UserStatus::Active->value,
            404
        );

        $user->loadMissing('alumniProfile');
        $profile = $user->alumniProfile;

        $graduationYear = $user->graduation_year;
        if ($graduationYear === null && $profile?->grad_year !== null) {
            $graduationYear = (int) $profile->grad_year;
        }

        $viewer = $request->user();
        $hasMentorshipColumn = Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship');
        $viewerRole = $viewer === null
            ? null
            : (is_string($viewer->role) ? $viewer->role : $viewer->role->value);
        $canRequestMentorship = $viewerRole === UserRole::Student->value
            && ($hasMentorshipColumn ? (bool) ($profile?->is_open_to_mentorship ?? false) : true)
            && $viewer !== null
            && ! $viewer->is($user);

        if ($viewer !== null && ! $viewer->is($user)) {
            $pointsLogService->awardOncePerDay(
                user: $viewer,
                points: 1,
                action: 'alumni_profile_view',
                contextKey: 'alumni-'.$user->id,
                description: 'Viewed alumni profile'
            );
        }

        return Inertia::render('alumni/Show', [
            'alumni' => [
                'id' => $user->id,
                'name' => $user->name,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'graduation_year' => $graduationYear,
                'faculty' => $profile?->faculty,
                'industry' => $profile?->industry,
                'location' => $profile?->location,
                'job_title' => $profile?->job_title,
                'company' => $profile?->current_company ?? $profile?->company,
                'bio' => $profile?->bio,
                'linkedin_url' => $profile?->linkedin_url,
                'is_open_to_mentorship' => $hasMentorshipColumn
                    ? (bool) ($profile?->is_open_to_mentorship ?? false)
                    : true,
                'profile_photo_url' => $profile?->profile_photo_path
                    ? Storage::disk('public')->url($profile->profile_photo_path)
                    : null,
                'mentorship_url' => $canRequestMentorship
                    ? route('mentorship.index', ['mentor' => $user->id])
                    : null,
            ],
        ]);
    }
}
