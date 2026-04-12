<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'company_website',
    'industry',
    'company_size',
    'company_description',
    'verification_document_path',
    'profile_photo_path',
])]
class EmployerProfile extends Model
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
