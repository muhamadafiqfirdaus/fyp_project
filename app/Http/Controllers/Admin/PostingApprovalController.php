<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostingStatus;
use App\Http\Controllers\Controller;
use App\Models\Posting;
use App\Services\PointsLogService;
use App\Services\PostingExpiryService;
use App\Support\PostingDescription;
use App\Support\ProfileImages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PostingApprovalController extends Controller
{
    public function __construct(
        private readonly PostingExpiryService $postingExpiryService,
        private readonly PointsLogService $pointsLogService
    ) {}

    /**
     * Display postings requiring moderation.
     */
    public function index(): Response
    {
        $this->postingExpiryService->expireApprovedPostings();

        $postings = Posting::query()
            ->where(function ($query): void {
                $query
                    ->where('status', '!=', PostingStatus::Expired->value)
                    ->orWhereNotNull('renewed_at');
            })
            ->with([
                'user:id,name,company_name,email,company_logo_path',
                'user.alumniProfile:profile_id,user_id,current_company,company,profile_photo_path',
                'user.employerProfile:profile_id,user_id,company_description,profile_photo_path',
            ])
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [PostingStatus::Pending->value])
            ->latest('created_at')
            ->get()
            ->map(fn (Posting $posting): array => [
                'id' => $posting->id,
                'type' => $posting->type,
                'title' => $posting->title,
                'description' => PostingDescription::sanitize($posting->description),
                'location' => $posting->location,
                'latitude' => $posting->latitude !== null ? (float) $posting->latitude : null,
                'longitude' => $posting->longitude !== null ? (float) $posting->longitude : null,
                'salary_min' => $posting->salary_min,
                'salary_max' => $posting->salary_max,
                'application_url' => $posting->application_url,
                'status' => is_string($posting->status) ? $posting->status : $posting->status?->value,
                'rejection_reason' => $posting->rejection_reason,
                'created_at' => $posting->created_at?->toDateTimeString(),
                'expires_at' => $posting->expires_at?->toDateTimeString(),
                'renewed_at' => $posting->renewed_at?->toDateTimeString(),
                'employer_name' => $posting->user?->name,
                'company_name' => $this->postingOrganization($posting),
                'company_description' => $posting->user?->employerProfile?->company_description,
                'employer_email' => $posting->user?->email,
                'submitter_avatar_url' => $posting->user !== null
                    ? ProfileImages::avatarForUser($posting->user)
                    : ProfileImages::url(null),
                'update_url' => route('admin.posting-approvals.update', $posting),
            ]);

        return Inertia::render('admin/PostingApprovals', [
            'postings' => $postings,
        ]);
    }

    /**
     * Update posting moderation status.
     */
    public function update(Request $request, Posting $posting): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_column(PostingStatus::cases(), 'value'))],
            'rejection_reason' => ['nullable', 'string', 'max:2000', Rule::requiredIf(
                fn () => $request->input('status') === PostingStatus::Rejected->value
            )],
        ]);

        $posting->fill([
            'status' => $validated['status'],
            'rejection_reason' => $validated['status'] === PostingStatus::Rejected->value
                ? $validated['rejection_reason']
                : null,
            'expires_at' => $validated['status'] === PostingStatus::Approved->value
                ? now()->addMonths(3)
                : null,
        ])->save();

        if ($validated['status'] === PostingStatus::Approved->value) {
            $posting->loadMissing('user');

            if ($posting->user !== null) {
                $this->pointsLogService->awardOnce(
                    user: $posting->user,
                    points: 15,
                    action: 'posting_approved',
                    contextKey: 'posting-'.$posting->id,
                    description: 'Approved job or internship posting'
                );
            }
        }

        return back()->with('status', 'Posting status updated.');
    }

    /**
     * Resolve the organization name shown for employer and alumni postings.
     */
    private function postingOrganization(Posting $posting): ?string
    {
        $user = $posting->user;

        if ($user === null) {
            return null;
        }

        return $user->company_name
            ?? $user->alumniProfile?->current_company
            ?? $user->alumniProfile?->company
            ?? $user->name;
    }
}
