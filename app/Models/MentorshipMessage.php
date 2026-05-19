<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'mentorship_request_id',
    'request_id',
    'sender_id',
    'message',
    'attachment_path',
    'attachment_original_name',
    'attachment_mime_type',
    'attachment_size',
    'sent_at',
])]
class MentorshipMessage extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attachment_size' => 'integer',
        ];
    }

    /**
     * Resolve model key for modern and legacy schemas.
     */
    public function getKeyName(): string
    {
        if (! Schema::hasTable($this->getTable())) {
            return 'id';
        }

        return Schema::hasColumn($this->getTable(), 'id') ? 'id' : 'message_id';
    }

    /**
     * Get the mentorship request this message belongs to.
     */
    public function mentorshipRequest(): BelongsTo
    {
        $foreignKey = Schema::hasTable($this->getTable()) && Schema::hasColumn($this->getTable(), 'mentorship_request_id')
            ? 'mentorship_request_id'
            : 'request_id';

        return $this->belongsTo(MentorshipRequest::class, $foreignKey, (new MentorshipRequest)->getKeyName());
    }

    /**
     * Get the sender user who authored this message.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
