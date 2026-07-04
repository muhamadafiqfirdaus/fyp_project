<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => [
                ...$this->emailRules(),
                function (string $attribute, mixed $value, Closure $fail) use ($input): void {
                    if (($input['role'] ?? null) !== UserRole::Student->value) {
                        return;
                    }

                    if (! preg_match('/^[a-z0-9._-]+@student\.mmu\.edu\.my$/i', (string) $value)) {
                        $fail('Students must register using their university email (<studentid>@student.mmu.edu.my).');
                    }
                },
            ],
            'password' => $this->passwordRules(),
            'role' => ['required', Rule::in([
                UserRole::Student->value,
                UserRole::Alumni->value,
                UserRole::Employer->value,
            ])],
            'graduation_year' => [
                'nullable',
                'integer',
                'digits:4',
                'min:1950',
                'max:'.((int) now()->format('Y') + 1),
                Rule::requiredIf(fn (): bool => ($input['role'] ?? null) === UserRole::Alumni->value),
            ],
            'national_id' => [
                'nullable',
                'string',
                'max:64',
                Rule::requiredIf(fn (): bool => ($input['role'] ?? null) === UserRole::Alumni->value && blank($input['passport_number'] ?? null)),
            ],
            'passport_number' => [
                'nullable',
                'string',
                'max:64',
                Rule::requiredIf(fn (): bool => ($input['role'] ?? null) === UserRole::Alumni->value && blank($input['national_id'] ?? null)),
            ],
            'company_name' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn (): bool => ($input['role'] ?? null) === UserRole::Employer->value),
            ],
            'support_document' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
                Rule::requiredIf(fn (): bool => in_array($input['role'] ?? null, [
                    UserRole::Alumni->value,
                    UserRole::Employer->value,
                ], true)),
            ],
        ])->validate();

        $supportDocumentPath = null;

        if (($input['support_document'] ?? null) instanceof UploadedFile) {
            /** @var UploadedFile $document */
            $document = $input['support_document'];
            $supportDocumentPath = $document->store('support-documents', ['disk' => 'local']);
        }

        return User::create([
            'name' => trim($validated['first_name'].' '.$validated['last_name']),
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'status' => $validated['role'] === UserRole::Student->value
                ? UserStatus::Active->value
                : UserStatus::Pending->value,
            'graduation_year' => $validated['graduation_year'] ?? null,
            'national_id' => $validated['national_id'] ?? null,
            'passport_number' => $validated['passport_number'] ?? null,
            'company_name' => $validated['company_name'] ?? null,
            'support_document_path' => $supportDocumentPath,
        ]);
    }
}
