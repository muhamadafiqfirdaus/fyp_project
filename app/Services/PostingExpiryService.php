<?php

namespace App\Services;

use App\Enums\PostingStatus;
use App\Models\Posting;

class PostingExpiryService
{
    /**
     * Mark approved postings as expired once their vacancy window ends.
     */
    public function expireApprovedPostings(): int
    {
        return Posting::query()
            ->where('status', PostingStatus::Approved->value)
            ->whereNotNull('expires_at', 'and')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => PostingStatus::Expired->value,
            ]);
    }
}
