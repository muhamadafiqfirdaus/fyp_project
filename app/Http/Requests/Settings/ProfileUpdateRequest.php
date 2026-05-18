<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Prepare incoming data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(array_filter([
            'student_linkedin_url' => $this->normalizeHttpUrl($this->input('student_linkedin_url')),
            'alumni_linkedin_url' => $this->normalizeHttpUrl($this->input('alumni_linkedin_url')),
            'employer_website' => $this->normalizeHttpUrl($this->input('employer_website')),
        ], fn (mixed $value): bool => $value !== null));

        if (($this->user()?->role?->value ?? $this->user()?->role) === UserRole::Alumni->value) {
            $this->merge([
                'alumni_skills' => $this->normalizeSkills($this->input('alumni_skills', [])),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = ($this->user()?->role?->value ?? $this->user()?->role);

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => $this->emailRules($this->user()->id),

            'graduation_year' => [
                'nullable',
                'integer',
                'digits:4',
                'min:1950',
                'max:'.((int) now()->format('Y') + 1),
                Rule::requiredIf(fn (): bool => $role === UserRole::Alumni->value),
            ],
            'company_name' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn (): bool => $role === UserRole::Employer->value),
            ],

            'student_id' => ['nullable', 'string', 'max:50'],
            'student_faculty' => ['nullable', 'string', 'max:255'],
            'student_program' => ['nullable', 'string', 'max:255'],
            'student_bio' => ['nullable', 'string', 'max:2000'],
            'student_linkedin_url' => ['nullable', 'url', 'max:255'],

            'alumni_current_company' => ['nullable', 'string', 'max:255'],
            'alumni_job_title' => ['nullable', 'string', 'max:255'],
            'alumni_faculty' => ['nullable', 'string', 'max:255'],
            'alumni_industry' => ['nullable', 'string', 'max:255'],
            'alumni_location' => ['nullable', 'string', 'max:255'],
            'alumni_bio' => ['nullable', 'string', 'max:2000'],
            'alumni_linkedin_url' => ['nullable', 'url', 'max:255'],
            'alumni_open_to_mentorship' => ['nullable', 'boolean'],
            'alumni_skills' => ['nullable', 'array', 'max:10'],
            'alumni_skills.*' => ['string', 'max:50'],

            'employer_website' => ['nullable', 'url', 'max:255'],
            'employer_industry' => ['nullable', 'string', 'max:255'],
            'employer_company_size' => ['nullable', 'string', 'max:255'],
            'employer_company_description' => ['nullable', 'string', 'max:4000'],

            'profile_photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'company_logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (($this->user()?->role?->value ?? $this->user()?->role) !== UserRole::Employer->value && $value !== null) {
                        $fail('Only employers can upload company logo.');
                    }
                },
            ],
            'employer_verification_document' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (($this->user()?->role?->value ?? $this->user()?->role) !== UserRole::Employer->value && $value !== null) {
                        $fail('Only employers can upload verification documents.');
                    }
                },
            ],
        ];
    }

    /**
     * Normalize URL-like input by adding https:// when protocol is missing.
     */
    private function normalizeHttpUrl(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^[a-z][a-z0-9+\-.]*:\/\//i', $trimmed)) {
            return $trimmed;
        }

        return 'https://'.$trimmed;
    }

    /**
     * Normalize alumni skills by trimming, dropping blanks, and de-duplicating.
     *
     * @return list<string>
     */
    private function normalizeSkills(mixed $value): array
    {
        $skills = is_array($value) ? $value : [$value];
        $normalized = [];
        $seen = [];

        foreach ($skills as $skill) {
            if (! is_string($skill)) {
                continue;
            }

            $trimmed = trim($skill);
            if ($trimmed === '') {
                continue;
            }

            $key = Str::lower($trimmed);
            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $normalized[] = $trimmed;
        }

        return $normalized;
    }
}
