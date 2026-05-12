<?php

namespace App\Http\Controllers;

use App\Enums\PostingStatus;
use App\Enums\PostingTrackingStatus;
use App\Models\Posting;
use App\Models\PostingTracking;
use App\Services\PostingExpiryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PostingTrackingController extends Controller
{
    public function __construct(private readonly PostingExpiryService $postingExpiryService) {}

    /**
     * Save a posting or update the user's application tracking status.
     */
    public function store(Request $request, Posting $posting): RedirectResponse
    {
        $this->postingExpiryService->expireApprovedPostings();
        $posting->refresh();
        $this->ensurePostingCanBeTracked($posting);

        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(array_column(PostingTrackingStatus::cases(), 'value')),
            ],
        ]);

        PostingTracking::query()->updateOrCreate(
            [
                'user_id' => $request->user()->getAuthIdentifier(),
                'posting_id' => $posting->id,
            ],
            [
                'status' => $validated['status'],
            ]
        );

        return back()->with('status', 'Posting tracking updated.');
    }

    /**
     * Remove the posting from the user's saved/application tracking list.
     */
    public function destroy(Request $request, Posting $posting): RedirectResponse
    {
        PostingTracking::query()
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->where('posting_id', $posting->id)
            ->delete();

        return back()->with('status', 'Posting removed from tracking.');
    }

    /**
     * Ensure only public, active postings can be saved or tracked.
     */
    private function ensurePostingCanBeTracked(Posting $posting): void
    {
        abort_unless(
            (is_string($posting->status) ? $posting->status : $posting->status?->value) === PostingStatus::Approved->value,
            404
        );

        abort_if($posting->expires_at !== null && $posting->expires_at->isPast(), 404);
    }
}
