<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'mentorship_request_id',
    'sender_id',
    'message',
])]
class MentorshipMessage extends Model
{
    /**
     * Get mentorship request thread for this message.
     */
    public function mentorshipRequest(): BelongsTo
    {
        return $this->belongsTo(MentorshipRequest::class, 'mentorship_request_id');
    }

    /**
     * Get sender who wrote this message.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
