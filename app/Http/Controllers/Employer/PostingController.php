<?php

namespace App\Http\Controllers\Employer;

use App\Enums\PostingStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Posting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PostingController extends Controller
{
    /**
     * Display postings for students and alumni.
     */
    public function browse(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $postings = Posting::query()
            ->where('status', PostingStatus::Approved->value)
            ->with('user:id,company_name,company_logo_path')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($innerQuery) use ($search): void {
                    $innerQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('company_name', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')
            ->get()
            ->map(fn (Posting $posting): array => [
                'id' => $posting->id,
                'type' => $posting->type,
                'title' => $posting->title,
                'description' => $posting->description,
                'location' => $posting->location,
                'application_url' => $posting->application_url,
                'company_name' => $posting->user?->company_name,
                'company_logo_url' => $posting->user?->company_logo_path
                    ? Storage::disk('public')->url($posting->user->company_logo_path)
                    : null,
                'status' => is_string($posting->status) ? $posting->status : $posting->status?->value,
                'rejection_reason' => $posting->rejection_reason,
                'created_at' => $posting->created_at?->toDateTimeString(),
                'show_url' => route('postings.show', $posting),
            ]);

        return Inertia::render('postings/Index', [
            'postings' => $postings,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Display posting details for students and alumni.
     */
    public function showBrowse(Posting $posting): Response
    {
        abort_unless(
            (is_string($posting->status) ? $posting->status : $posting->status?->value) === PostingStatus::Approved->value,
            404
        );

        $posting->loadMissing('user:id,company_name,company_logo_path');

        return Inertia::render('postings/Show', [
            'posting' => [
                'id' => $posting->id,
                'type' => $posting->type,
                'title' => $posting->title,
                'description' => $posting->description,
                'location' => $posting->location,
                'application_url' => $posting->application_url,
                'company_name' => $posting->user?->company_name,
                'company_logo_url' => $posting->user?->company_logo_path
                    ? Storage::disk('public')->url($posting->user->company_logo_path)
                    : null,
                'status' => is_string($posting->status) ? $posting->status : $posting->status?->value,
                'rejection_reason' => $posting->rejection_reason,
                'created_at' => $posting->created_at?->toDateTimeString(),
            ],
        ]);
    }

    /**
     * Display employer postings page.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $postings = Posting::query()
            ->where('user_id', $user->id)
            ->latest('created_at')
            ->get()
            ->map(fn (Posting $posting): array => [
                'id' => $posting->id,
                'type' => $posting->type,
                'title' => $posting->title,
                'description' => $posting->description,
                'location' => $posting->location,
                'application_url' => $posting->application_url,
                'status' => is_string($posting->status) ? $posting->status : $posting->status?->value,
                'rejection_reason' => $posting->rejection_reason,
                'created_at' => $posting->created_at?->toDateTimeString(),
                'update_url' => route('employer.postings.update', $posting),
                'delete_url' => route('employer.postings.destroy', $posting),
            ]);

        return Inertia::render('employer/Postings', [
            'postings' => $postings,
            'store_url' => route('employer.postings.store'),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Store a new posting.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensureEmployerApproved($request);

        $validated = $this->validatePosting($request);

        Posting::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'status' => PostingStatus::Pending->value,
            'rejection_reason' => null,
        ]);

        return back()->with('status', 'Posting submitted for admin review.');
    }

    /**
     * Update an existing posting.
     */
    public function update(Request $request, Posting $posting): RedirectResponse
    {
        $this->ensureEmployerApproved($request);
        abort_unless($posting->user_id === $request->user()->id, 403);

        $validated = $this->validatePosting($request);
        $posting->update([
            ...$validated,
            'status' => PostingStatus::Pending->value,
            'rejection_reason' => null,
        ]);

        return back()->with('status', 'Posting updated and resubmitted for admin review.');
    }

    /**
     * Delete a posting.
     */
    public function destroy(Request $request, Posting $posting): RedirectResponse
    {
        $this->ensureEmployerApproved($request);
        abort_unless($posting->user_id === $request->user()->id, 403);

        $posting->delete();

        return back()->with('status', 'Posting deleted successfully.');
    }

    /**
     * Validate posting payload.
     *
     * @return array<string, mixed>
     */
    private function validatePosting(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:job,internship'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'application_url' => ['nullable', 'url', 'max:1000'],
        ]);
    }

    /**
     * Ensure employer account has been approved by admin.
     */
    private function ensureEmployerApproved(Request $request): void
    {
        $statusAttribute = $request->user()->status;
        $status = is_string($statusAttribute) ? $statusAttribute : $statusAttribute?->value;

        abort_unless(
            $status === UserStatus::Active->value,
            403,
            'Employer account must be approved by admin before posting jobs or internships.'
        );
    }
}
