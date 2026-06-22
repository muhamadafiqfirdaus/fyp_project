<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Storage;

class ProfileImages
{
    private const DEFAULT_PROFILE_IMAGE = 'images/default-profile.svg';

    public static function url(?string $profilePhotoPath): string
    {
        return $profilePhotoPath !== null
            ? Storage::disk('public')->url($profilePhotoPath)
            : asset(self::DEFAULT_PROFILE_IMAGE);
    }

    public static function avatarForUser(User $user, bool $includeCompanyLogo = true): string
    {
        $profilePhotoPath = $user->studentProfile?->profile_photo_path
            ?? $user->alumniProfile?->profile_photo_path
            ?? $user->employerProfile?->profile_photo_path
            ?? ($includeCompanyLogo ? $user->company_logo_path : null);

        return self::url($profilePhotoPath);
    }
}
