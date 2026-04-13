<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'student_id',
    'alumni_id',
    'status',
    'topic',
    'reason',
    'requested_at',
    'request_message',
    'responded_at',
])]
class MentorshipRequest extends Model
{
    /**
     * Resolve primary key name for legacy/new schemas.
     */
    public function getKeyName(): string
    {
        if (Schema::hasColumn($this->getTable(), 'id')) {
            return 'id';
        }

        if (Schema::hasColumn($this->getTable(), 'request_id')) {
            return 'request_id';
        }

        return parent::getKeyName();
    }

    /**
     * Get the student who created the request.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Get the alumni who receives the request.
     */
    public function alumni(): BelongsTo
    {
        return $this->belongsTo(User::class, 'alumni_id');
    }

    /**
     * Get all messages in this mentorship request thread.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(MentorshipMessage::class, 'mentorship_request_id');
    }
}
