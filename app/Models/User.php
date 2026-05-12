<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable([
    'name',
    'first_name',
    'last_name',
    'email',
    'password',
    'role',
    'status',
    'graduation_year',
    'national_id',
    'passport_number',
    'company_name',
    'support_document_path',
    'company_logo_path',
])]
#[Hidden([
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'remember_token',
    'national_id',
    'passport_number',
    'support_document_path',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get postings created by this user.
     */
    public function postings(): HasMany
    {
        return $this->hasMany(Posting::class);
    }

    /**
     * Get saved/application tracking entries owned by this user.
     */
    public function postingTrackings(): HasMany
    {
        return $this->hasMany(PostingTracking::class);
    }

    /**
     * Get events created by this user.
     */
    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    /**
     * Get event registrations created by this user.
     */
    public function eventRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /**
     * Get points log entries created for this user.
     */
    public function pointsLogs(): HasMany
    {
        return $this->hasMany(PointsLog::class);
    }

    /**
     * Get the student profile associated with the user.
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * Get the alumni profile associated with the user.
     */
    public function alumniProfile(): HasOne
    {
        return $this->hasOne(AlumniProfile::class);
    }

    /**
     * Get the employer profile associated with the user.
     */
    public function employerProfile(): HasOne
    {
        return $this->hasOne(EmployerProfile::class);
    }

    /**
     * Calculate the user's profile completion status.
     *
     * @return array{required:int,filled:int,percentage:int,complete:bool}
     */
    public function profileCompletion(): array
    {
        $requiredValues = [
            $this->first_name,
            $this->last_name,
            $this->email,
        ];

        switch ($this->roleValue()) {
            case UserRole::Student->value:
                $studentProfile = $this->relationLoaded('studentProfile')
                    ? $this->getRelation('studentProfile')
                    : $this->studentProfile()->first();

                $requiredValues = array_merge($requiredValues, [
                    $studentProfile?->student_id,
                    $studentProfile?->faculty,
                    $studentProfile?->program,
                    $studentProfile?->profile_photo_path,
                ]);
                break;

            case UserRole::Alumni->value:
                $alumniProfile = $this->relationLoaded('alumniProfile')
                    ? $this->getRelation('alumniProfile')
                    : $this->alumniProfile()->first();

                $requiredValues = array_merge($requiredValues, [
                    $this->graduation_year,
                    $alumniProfile?->current_company,
                    $alumniProfile?->job_title,
                    $alumniProfile?->profile_photo_path,
                ]);
                break;

            case UserRole::Employer->value:
                $employerProfile = $this->relationLoaded('employerProfile')
                    ? $this->getRelation('employerProfile')
                    : $this->employerProfile()->first();

                $requiredValues = array_merge($requiredValues, [
                    $this->company_name,
                    $employerProfile?->company_website,
                    $employerProfile?->industry,
                    $this->company_logo_path,
                    $employerProfile?->verification_document_path,
                ]);
                break;
        }

        $required = count($requiredValues);
        $filled = count(array_filter(
            $requiredValues,
            fn (mixed $value): bool => $this->isProfileFieldFilled($value)
        ));

        return [
            'required' => $required,
            'filled' => $filled,
            'percentage' => $required > 0 ? (int) floor(($filled / $required) * 100) : 100,
            'complete' => $required > 0 && $filled === $required,
        ];
    }

    /**
     * Resolve the role as a string value regardless of enum casting state.
     */
    public function roleValue(): string
    {
        if ($this->role instanceof UserRole) {
            return $this->role->value;
        }

        return (string) $this->role;
    }

    /**
     * Resolve the account status as a string value regardless of enum casting state.
     */
    public function statusValue(): string
    {
        if ($this->status instanceof UserStatus) {
            return $this->status->value;
        }

        return (string) $this->status;
    }

    /**
     * Determine whether a profile field has a meaningful value.
     */
    private function isProfileFieldFilled(mixed $value): bool
    {
        if (is_string($value)) {
            return trim($value) !== '';
        }

        return $value !== null;
    }
}
