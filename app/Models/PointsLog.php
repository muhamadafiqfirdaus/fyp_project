<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'points',
    'action',
    'context_key',
    'awarded_on',
    'description',
])]
class PointsLog extends Model
{
    /**
     * Get the user who received the points entry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
