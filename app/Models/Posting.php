<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'type',
    'title',
    'description',
    'location',
    'application_url',
])]
class Posting extends Model
{
    /**
     * Get the employer who owns the posting.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
