<?php

namespace App\Models;

use App\Enums\PostingTrackingStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'posting_id',
    'status',
])]
class PostingTracking extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostingTrackingStatus::class,
        ];
    }

    /**
     * Get the user tracking this posting.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the tracked posting.
     */
    public function posting(): BelongsTo
    {
        return $this->belongsTo(Posting::class);
    }

    /**
     * Resolve the tracking status as a string value.
     */
    public function statusValue(): string
    {
        if ($this->status instanceof PostingTrackingStatus) {
            return $this->status->value;
        }

        return (string) $this->status;
    }
}
