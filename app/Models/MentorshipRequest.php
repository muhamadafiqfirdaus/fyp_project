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
    'title',
    'topic',
    'request_message',
    'reason',
    'status',
    'requested_at',
    'responded_at',
    'cancelled_by',
    'cancelled_at',
    'cancellation_reason',
])]
class MentorshipRequest extends Model
{
    /**
     * Resolve model key for modern and legacy schemas.
     */
    public function getKeyName(): string
    {
        if (! Schema::hasTable($this->getTable())) {
            return 'id';
        }

        return Schema::hasColumn($this->getTable(), 'id') ? 'id' : 'request_id';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'responded_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Get the student who submitted the request.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    /**
     * Get the alumni mentor associated with the request.
     */
    public function alumni(): BelongsTo
    {
        return $this->belongsTo(User::class, 'alumni_id');
    }

    /**
     * Get the user who cancelled the request, if any.
     */
    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * Get all messages under this mentorship request.
     */
    public function messages(): HasMany
    {
        $foreignKey = Schema::hasTable('mentorship_messages') && Schema::hasColumn('mentorship_messages', 'mentorship_request_id')
            ? 'mentorship_request_id'
            : 'request_id';

        return $this->hasMany(MentorshipMessage::class, $foreignKey, $this->getKeyName());
    }
}
