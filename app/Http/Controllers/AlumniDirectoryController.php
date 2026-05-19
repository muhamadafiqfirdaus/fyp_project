<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\AlumniEngagementService;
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
    public function index(Request $request, AlumniEngagementService $engagementService): Response
    {
        $filters = [
            'search' => trim((string) $request->string('search')),
            'faculty' => trim((string) $request->string('faculty')),
            'year' => trim((string) $request->string('year')),
        ];

        $query = User::query()
            ->where('role', UserRole::Alumni->value)
            ->where('status', UserStatus::Active->value)
            ->with('alumniProfile');

        $hasMentorshipColumn = Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship');
        $hasSkillsColumn = Schema::hasColumn('alumni_profiles', 'skills');

        if ($filters['search'] !== '') {
            $search = $filters['search'];

            $query->where(function ($builder) use ($hasSkillsColumn, $search): void {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereHas('alumniProfile', function ($profileQuery) use ($hasSkillsColumn, $search): void {
                        $profileQuery
                            ->where('current_company', 'like', "%{$search}%")
                            ->orWhere('company', 'like', "%{$search}%")
                            ->orWhere('industry', 'like', "%{$search}%");

                        if ($hasSkillsColumn) {
                            $profileQuery->orWhere('skills', 'like', "%{$search}%");
                        }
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
                'skills' => $this->profileSkills($profile?->skills),
                'location' => $profile?->location,
                'job_title' => $profile?->job_title,
                'company' => $profile?->current_company ?? $profile?->company,
                'graduation_year' => $graduationYear,
                'bio' => $profile?->bio,
                'is_open_to_mentorship' => $hasMentorshipColumn
                    ? (bool) ($profile?->is_open_to_mentorship ?? false)
                    : true,
                'profile_photo_url' => $profilePhotoPath ? Storage::disk('public')->url($profilePhotoPath) : null,
                'show_url' => route('alumni-directory.show', $alumniUser),
            ];
        }));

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
            'topEngagedAlumni' => $engagementService->studentLeaderboard(),
        ]);
    }

    /**
     * Display a public alumni profile.
     */
    public function show(Request $request, User $user): Response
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

        return Inertia::render('alumni/Show', [
            'alumni' => [
                'id' => $user->id,
                'name' => $user->name,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'graduation_year' => $graduationYear,
                'faculty' => $profile?->faculty,
                'industry' => $profile?->industry,
                'skills' => $this->profileSkills($profile?->skills),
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
}
