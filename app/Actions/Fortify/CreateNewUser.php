<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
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
            'email' => $this->emailRules(),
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
                Rule::requiredIf(fn (): bool => ($input['role'] ?? null) === UserRole::Employer->value),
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
            'status' => UserStatus::Pending->value,
            'graduation_year' => $validated['graduation_year'] ?? null,
            'company_name' => $validated['company_name'] ?? null,
            'support_document_path' => $supportDocumentPath,
        ]);
    }
}
