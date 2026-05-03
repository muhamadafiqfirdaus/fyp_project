<?php

namespace App\Http\Controllers\Settings;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\AlumniProfile;
use App\Models\EmployerProfile;
use App\Models\StudentProfile;
use App\Models\User;
use App\Services\PointsLogService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user()->loadMissing(['studentProfile', 'alumniProfile', 'employerProfile']);
        $role = $this->roleValue($user);

        $studentProfile = $role === UserRole::Student->value ? $user->studentProfile : null;
        $alumniProfile = $role === UserRole::Alumni->value ? $user->alumniProfile : null;
        $employerProfile = $role === UserRole::Employer->value ? $user->employerProfile : null;

        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
            'profileCompletion' => $user->profileCompletion(),
            'companyLogoUrl' => $user->company_logo_path
                ? Storage::disk('public')->url($user->company_logo_path)
                : null,
            'profilePhotoUrl' => $this->profilePhotoUrl(
                $studentProfile?->profile_photo_path
                    ?? $alumniProfile?->profile_photo_path
                    ?? $employerProfile?->profile_photo_path
            ),
            'employerVerificationDocumentName' => $employerProfile?->verification_document_path
                ? basename($employerProfile->verification_document_path)
                : null,
            'roleProfile' => [
                'student_id' => $studentProfile?->student_id,
                'student_faculty' => $studentProfile?->faculty,
                'student_program' => $studentProfile?->program,
                'student_bio' => $studentProfile?->bio,
                'student_linkedin_url' => $studentProfile?->linkedin_url,

                'alumni_current_company' => $alumniProfile?->current_company ?? $alumniProfile?->company,
                'alumni_job_title' => $alumniProfile?->job_title,
                'alumni_faculty' => $alumniProfile?->faculty,
                'alumni_grad_year' => $alumniProfile?->grad_year,
                'alumni_industry' => $alumniProfile?->industry,
                'alumni_location' => $alumniProfile?->location,
                'alumni_bio' => $alumniProfile?->bio,
                'alumni_linkedin_url' => $alumniProfile?->linkedin_url,
                'alumni_open_to_mentorship' => (bool) ($alumniProfile?->is_open_to_mentorship ?? false),

                'employer_website' => $employerProfile?->company_website,
                'employer_industry' => $employerProfile?->industry,
                'employer_company_size' => $employerProfile?->company_size,
                'employer_company_description' => $employerProfile?->company_description,
            ],
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, PointsLogService $pointsLogService): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user()->loadMissing(['studentProfile', 'alumniProfile', 'employerProfile']);
        $role = $this->roleValue($user);

        $firstName = (string) ($validated['first_name'] ?? $user->first_name ?? '');
        $lastName = (string) ($validated['last_name'] ?? $user->last_name ?? '');

        $user->fill(Arr::only($validated, [
            'first_name',
            'last_name',
            'email',
            'graduation_year',
            'company_name',
        ]));
        $user->name = trim($firstName.' '.$lastName);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if (($validated['company_logo'] ?? null) instanceof UploadedFile) {
            if ($user->company_logo_path !== null) {
                Storage::disk('public')->delete($user->company_logo_path);
            }

            $user->company_logo_path = $validated['company_logo']->store('company-logos', ['disk' => 'public']);
        }

        $user->save();

        if ($role === UserRole::Student->value) {
            $studentProfile = $user->studentProfile ?? new StudentProfile(['user_id' => $user->id]);

            if (($validated['profile_photo'] ?? null) instanceof UploadedFile) {
                if ($studentProfile->profile_photo_path !== null) {
                    Storage::disk('public')->delete($studentProfile->profile_photo_path);
                }

                $studentProfile->profile_photo_path = $validated['profile_photo']->store('profile-photos', ['disk' => 'public']);
            }

            $studentProfile->fill([
                'student_id' => $validated['student_id'] ?? null,
                'faculty' => $validated['student_faculty'] ?? null,
                'program' => $validated['student_program'] ?? null,
                'bio' => $validated['student_bio'] ?? null,
                'linkedin_url' => $validated['student_linkedin_url'] ?? null,
            ]);

            $studentProfile->user()->associate($user);
            $studentProfile->save();
        }

        if ($role === UserRole::Alumni->value) {
            $alumniProfile = $user->alumniProfile ?? new AlumniProfile(['user_id' => $user->id]);
            $hasMentorshipColumn = Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship');

            if (($validated['profile_photo'] ?? null) instanceof UploadedFile) {
                if ($alumniProfile->profile_photo_path !== null) {
                    Storage::disk('public')->delete($alumniProfile->profile_photo_path);
                }

                $alumniProfile->profile_photo_path = $validated['profile_photo']->store('profile-photos', ['disk' => 'public']);
            }

            $alumniProfile->fill([
                'current_company' => $validated['alumni_current_company'] ?? null,
                'company' => $validated['alumni_current_company'] ?? null,
                'job_title' => $validated['alumni_job_title'] ?? null,
                'faculty' => $validated['alumni_faculty'] ?? null,
                'grad_year' => $validated['graduation_year'] ?? null,
                'industry' => $validated['alumni_industry'] ?? null,
                'location' => $validated['alumni_location'] ?? null,
                'bio' => $validated['alumni_bio'] ?? null,
                'linkedin_url' => $validated['alumni_linkedin_url'] ?? null,
            ]);

            if ($hasMentorshipColumn) {
                $alumniProfile->setAttribute(
                    'is_open_to_mentorship',
                    (bool) ($validated['alumni_open_to_mentorship'] ?? false)
                );
            }

            $alumniProfile->user()->associate($user);
            $alumniProfile->save();

            $user->load('alumniProfile');

            if ($user->profileCompletion()['complete']) {
                $pointsLogService->awardOnce(
                    user: $user,
                    points: 20,
                    action: 'profile_completed',
                    contextKey: 'profile',
                    description: 'Completed alumni profile'
                );
            }
        }

        if ($role === UserRole::Employer->value) {
            $employerProfile = $user->employerProfile ?? new EmployerProfile(['user_id' => $user->id]);
            $hasLegacyCompanyName = Schema::hasColumn('employer_profiles', 'company_name');
            $hasLegacyWebsite = Schema::hasColumn('employer_profiles', 'website');
            $hasLegacyDescription = Schema::hasColumn('employer_profiles', 'description');
            $hasLegacyRegCertPath = Schema::hasColumn('employer_profiles', 'reg_cert_path');

            if (($validated['profile_photo'] ?? null) instanceof UploadedFile) {
                if ($employerProfile->profile_photo_path !== null) {
                    Storage::disk('public')->delete($employerProfile->profile_photo_path);
                }

                $employerProfile->profile_photo_path = $validated['profile_photo']->store('profile-photos', ['disk' => 'public']);
            }

            if (($validated['employer_verification_document'] ?? null) instanceof UploadedFile) {
                if ($employerProfile->verification_document_path !== null) {
                    Storage::disk('local')->delete($employerProfile->verification_document_path);
                }

                $employerProfile->verification_document_path = $validated['employer_verification_document']
                    ->store('employer-verification-documents', ['disk' => 'local']);

                if ($hasLegacyRegCertPath) {
                    $employerProfile->setAttribute('reg_cert_path', $employerProfile->verification_document_path);
                }
            }

            $employerProfile->fill([
                'company_website' => $validated['employer_website'] ?? null,
                'industry' => $validated['employer_industry'] ?? null,
                'company_size' => $validated['employer_company_size'] ?? null,
                'company_description' => $validated['employer_company_description'] ?? null,
            ]);

            if ($hasLegacyCompanyName) {
                $employerProfile->setAttribute('company_name', $user->company_name);
            }

            if ($hasLegacyWebsite) {
                $employerProfile->setAttribute('website', $validated['employer_website'] ?? null);
            }

            if ($hasLegacyDescription) {
                $employerProfile->setAttribute('description', $validated['employer_company_description'] ?? null);
            }

            $employerProfile->user()->associate($user);
            $employerProfile->save();
        }

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    /**
     * Resolve the user's role as a string value.
     */
    private function roleValue(User $user): string
    {
        return is_string($user->role) ? $user->role : $user->role->value;
    }

    /**
     * Build a profile photo URL for public files.
     */
    private function profilePhotoUrl(?string $profilePhotoPath): ?string
    {
        if ($profilePhotoPath === null) {
            return null;
        }

        return Storage::disk('public')->url($profilePhotoPath);
    }
}
