<?php

namespace App\Services;

use App\Enums\PostingStatus;
use App\Models\Conversation;
use App\Models\DirectMessage;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EmployerDashboardService
{
    /**
     * Build the employer-specific dashboard summary.
     *
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $user->loadMissing('employerProfile');

        $postings = $this->postingSummary($user);
        $messages = $this->messageSummary($user);

        return [
            'profile' => [
                'completion' => $user->profileCompletion(),
                'company_name' => $user->company_name,
                'industry' => $user->employerProfile?->industry,
                'company_website' => $user->employerProfile?->company_website,
                'company_description' => $user->employerProfile?->company_description,
                'company_logo_path' => $user->company_logo_path,
            ],
            'action_items' => $this->actionItems($user, $postings, $messages),
            'postings' => $postings,
            'messages' => $messages,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function postingSummary(User $user): array
    {
        $query = Posting::query()->where('user_id', $user->id);
        $now = now();
        $expiringCutoff = $now->copy()->addDays(14);

        $latest = (clone $query)
            ->latest('updated_at')
            ->limit(4)
            ->get()
            ->map(fn (Posting $posting): array => [
                'id' => $posting->id,
                'title' => $posting->title,
                'type' => $posting->type,
                'status' => is_string($posting->status)
                    ? $posting->status
                    : $posting->status?->value,
                'expires_at' => $posting->expires_at?->toDateString(),
                'href' => route('employer.postings.index'),
            ])
            ->all();

        return [
            'active' => (clone $query)
                ->where('status', PostingStatus::Approved->value)
                ->where(function (Builder $query) use ($now): void {
                    $query
                        ->whereNull('expires_at')
                        ->orWhere('expires_at', '>', $now);
                })
                ->count(),
            'pending' => (clone $query)->where('status', PostingStatus::Pending->value)->count(),
            'expired' => (clone $query)->where('status', PostingStatus::Expired->value)->count(),
            'rejected' => (clone $query)->where('status', PostingStatus::Rejected->value)->count(),
            'expiring_soon' => (clone $query)
                ->where('status', PostingStatus::Approved->value)
                ->whereNotNull('expires_at')
                ->whereBetween('expires_at', [$now, $expiringCutoff])
                ->count(),
            'latest' => $latest,
            'href' => route('employer.postings.index'),
            'create_href' => route('employer.postings.create'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function messageSummary(User $user): array
    {
        $conversationIds = Conversation::query()
            ->whereHas('participants', fn ($query) => $query->where('user_id', $user->id))
            ->pluck('id');

        return [
            'conversations' => $conversationIds->count(),
            'posting_conversations' => Conversation::query()
                ->whereIn('id', $conversationIds)
                ->where('type', 'posting')
                ->count(),
            'latest_count' => DirectMessage::query()
                ->whereIn('conversation_id', $conversationIds)
                ->where('sender_id', '!=', $user->id)
                ->count(),
            'href' => route('messages.index'),
        ];
    }

    /**
     * @param  array<string, mixed>  $postings
     * @param  array<string, mixed>  $messages
     * @return array<int, array<string, mixed>>
     */
    private function actionItems(User $user, array $postings, array $messages): array
    {
        $items = [];

        if ($user->profileCompletion()['complete'] === false) {
            $items[] = [
                'label' => 'Complete company profile',
                'description' => 'Add company details, logo, and verification document.',
                'href' => route('profile.edit'),
                'priority' => 'high',
            ];
        }

        if ($postings['rejected'] > 0) {
            $items[] = [
                'label' => 'Edit rejected posting',
                'description' => $postings['rejected'].' posting needs changes before approval.',
                'href' => route('employer.postings.index'),
                'priority' => 'high',
            ];
        }

        if ($postings['expired'] > 0) {
            $items[] = [
                'label' => 'Renew expired posting',
                'description' => $postings['expired'].' posting can be renewed for review.',
                'href' => route('employer.postings.index'),
                'priority' => 'medium',
            ];
        }

        if ($postings['expiring_soon'] > 0) {
            $items[] = [
                'label' => 'Check expiring posting',
                'description' => $postings['expiring_soon'].' approved posting expires within 14 days.',
                'href' => route('employer.postings.index'),
                'priority' => 'medium',
            ];
        }

        if ($postings['active'] === 0 && $postings['pending'] === 0) {
            $items[] = [
                'label' => 'Post a job or internship',
                'description' => 'Create your first opportunity for MMU talent.',
                'href' => route('employer.postings.create'),
                'priority' => 'medium',
            ];
        }

        if ($messages['conversations'] > 0) {
            $items[] = [
                'label' => 'Review candidate messages',
                'description' => $messages['conversations'].' conversation available in messages.',
                'href' => route('messages.index'),
                'priority' => 'low',
            ];
        }

        return array_slice($items, 0, 5);
    }
}
