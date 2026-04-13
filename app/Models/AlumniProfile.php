<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'current_company',
    'company',
    'job_title',
    'industry',
    'location',
    'faculty',
    'grad_year',
    'is_open_to_mentorship',
    'bio',
    'linkedin_url',
    'profile_photo_path',
])]
class AlumniProfile extends Model
{
    protected $primaryKey = 'profile_id';

    protected $keyType = 'int';

    public $incrementing = true;

    /**
     * Get the user who owns the profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
