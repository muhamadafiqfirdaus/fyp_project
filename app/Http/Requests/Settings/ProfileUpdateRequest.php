<?php

namespace App\Http\Requests\Settings;

use App\Enums\UserRole;
use App\Concerns\ProfileValidationRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()->id),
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
        ];
    }
}
