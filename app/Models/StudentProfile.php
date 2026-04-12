<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'student_id',
    'faculty',
    'program',
    'bio',
    'linkedin_url',
    'profile_photo_path',
])]
class StudentProfile extends Model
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
