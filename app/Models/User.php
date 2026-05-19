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
    'email_verification_otp',
    'email_verification_otp_expires_at',
    'email_verification_otp_sent_at',
    'email_verification_otp_attempts',
])]
#[Hidden([
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'remember_token',
    'national_id',
    'passport_number',
    'support_document_path',
    'email_verification_otp',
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
            'email_verification_otp_expires_at' => 'datetime',
            'email_verification_otp_sent_at' => 'datetime',
            'email_verification_otp_attempts' => 'integer',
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
     * Get direct conversation participant records for this user.
     */
    public function conversationParticipants(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    /**
     * Get direct messages sent by this user.
     */
    public function directMessages(): HasMany
    {
        return $this->hasMany(DirectMessage::class, 'sender_id');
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
     * @return array{required:int,filled:int,percentage:int,complete:bool,items:array<int,array{key:string,label:string,complete:bool}>}
     */
    public function profileCompletion(): array
    {
        $items = $this->profileCompletionItems();

        $required = count($items);
        $filled = count(array_filter(
            $items,
            fn (array $item): bool => $item['complete']
        ));

        return [
            'required' => $required,
            'filled' => $filled,
            'percentage' => $required > 0 ? (int) floor(($filled / $required) * 100) : 100,
            'complete' => $required > 0 && $filled === $required,
            'items' => $items,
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

    /**
     * Build the role-aware profile completion checklist.
     *
     * @return array<int,array{key:string,label:string,complete:bool}>
     */
    private function profileCompletionItems(): array
    {
        $items = [
            $this->completionItem('first_name', 'First name', $this->first_name),
            $this->completionItem('last_name', 'Last name', $this->last_name),
            $this->completionItem('email', 'Email address', $this->email),
        ];

        switch ($this->roleValue()) {
            case UserRole::Student->value:
                $studentProfile = $this->relationLoaded('studentProfile')
                    ? $this->getRelation('studentProfile')
                    : $this->studentProfile()->first();

                return array_merge($items, [
                    $this->completionItem('student_id', 'Student ID', $studentProfile?->student_id),
                    $this->completionItem('student_faculty', 'Faculty', $studentProfile?->faculty),
                    $this->completionItem('student_program', 'Program', $studentProfile?->program),
                    $this->completionItem('profile_photo', 'Profile photo', $studentProfile?->profile_photo_path),
                ]);

            case UserRole::Alumni->value:
                $alumniProfile = $this->relationLoaded('alumniProfile')
                    ? $this->getRelation('alumniProfile')
                    : $this->alumniProfile()->first();

                return array_merge($items, [
                    $this->completionItem('graduation_year', 'Graduation year', $this->graduation_year),
                    $this->completionItem('current_company', 'Current company', $alumniProfile?->current_company),
                    $this->completionItem('job_title', 'Job title', $alumniProfile?->job_title),
                    $this->completionItem('profile_photo', 'Profile photo', $alumniProfile?->profile_photo_path),
                ]);

            case UserRole::Employer->value:
                $employerProfile = $this->relationLoaded('employerProfile')
                    ? $this->getRelation('employerProfile')
                    : $this->employerProfile()->first();

                return array_merge($items, [
                    $this->completionItem('company_name', 'Company name', $this->company_name),
                    $this->completionItem('company_website', 'Company website', $employerProfile?->company_website),
                    $this->completionItem('industry', 'Industry', $employerProfile?->industry),
                    $this->completionItem('company_logo', 'Company logo', $this->company_logo_path),
                    $this->completionItem('verification_document', 'Verification document', $employerProfile?->verification_document_path),
                ]);
        }

        return $items;
    }

    /**
     * Build one checklist item from a profile field value.
     *
     * @return array{key:string,label:string,complete:bool}
     */
    private function completionItem(string $key, string $label, mixed $value): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'complete' => $this->isProfileFieldFilled($value),
        ];
    }
}
