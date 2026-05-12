<?php

namespace App\Models;

use App\Enums\PostingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'type',
    'title',
    'description',
    'location',
    'latitude',
    'longitude',
    'salary_min',
    'salary_max',
    'application_url',
    'status',
    'rejection_reason',
    'expires_at',
    'renewed_at',
])]
class Posting extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostingStatus::class,
            'expires_at' => 'datetime',
            'renewed_at' => 'datetime',
        ];
    }

    /**
     * Get the employer who owns the posting.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get saved/application tracking entries for this posting.
     */
    public function trackings(): HasMany
    {
        return $this->hasMany(PostingTracking::class);
    }
}
