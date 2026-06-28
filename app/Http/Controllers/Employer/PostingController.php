<?php

namespace App\Http\Controllers\Employer;

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Posting;
use App\Models\User;
use App\Services\PostingExpiryService;
use App\Support\PostingDescription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PostingController extends Controller
{
    public function __construct(private readonly PostingExpiryService $postingExpiryService) {}

    /**
     * Display postings for students and alumni.
     */
    public function browse(Request $request): Response
    {
        $this->postingExpiryService->expireApprovedPostings();

        $search = trim((string) $request->query('search', ''));
        $location = trim((string) $request->query('location', ''));
        $type = in_array($request->query('type'), ['job', 'internship'], true)
            ? (string) $request->query('type')
            : '';

        $postingsPaginator = Posting::query()
            ->where('status', PostingStatus::Approved->value)
            ->where(function ($query): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->when($type !== '', fn ($query) => $query->where('type', $type))
            ->with([
                'user:id,name,company_name,company_logo_path,graduation_year,role',
                'user.alumniProfile:profile_id,user_id,current_company,company,job_title,grad_year',
            ])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($innerQuery) use ($search): void {
                    $innerQuery
                        ->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery
                                ->where('company_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%")
                                ->orWhereHas('alumniProfile', function ($profileQuery) use ($search): void {
                                    $profileQuery
                                        ->where('current_company', 'like', "%{$search}%")
                                        ->orWhere('company', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->when($location !== '', fn ($query) => $query->where('location', 'like', "%{$location}%"))
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Posting $posting): array => [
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
                'company_name' => $this->postingOrganization($posting),
                'shared_by' => $this->postingSharer($posting),
                'company_logo_url' => $posting->user?->company_logo_path
                    ? Storage::disk('public')->url($posting->user->company_logo_path)
                    : null,
                'status' => is_string($posting->status) ? $posting->status : $posting->status?->value,
                'rejection_reason' => $posting->rejection_reason,
                'created_at' => $posting->created_at?->toDateTimeString(),
                'expires_at' => $posting->expires_at?->toDateTimeString(),
                'show_url' => route('postings.show', $posting),
            ]);

        return Inertia::render('postings/Index', [
            'postings' => $postingsPaginator->items(),
            'pagination' => [
                'current_page' => $postingsPaginator->currentPage(),
                'last_page' => $postingsPaginator->lastPage(),
                'per_page' => $postingsPaginator->perPage(),
                'total' => $postingsPaginator->total(),
                'from' => $postingsPaginator->firstItem(),
                'to' => $postingsPaginator->lastItem(),
                'prev_page_url' => $postingsPaginator->previousPageUrl(),
                'next_page_url' => $postingsPaginator->nextPageUrl(),
            ],
            'filters' => [
                'search' => $search,
                'location' => $location,
                'type' => $type,
            ],
        ]);
    }

    /**
     * Display posting details for students and alumni.
     */
    public function showBrowse(Posting $posting): Response
    {
        $this->postingExpiryService->expireApprovedPostings();
        $posting->refresh();

        abort_unless(
            (is_string($posting->status) ? $posting->status : $posting->status?->value) === PostingStatus::Approved->value,
            404
        );
        abort_if($posting->expires_at !== null && $posting->expires_at->isPast(), 404);

        $posting->loadMissing([
            'user:id,name,company_name,company_logo_path,graduation_year,role',
            'user.alumniProfile:profile_id,user_id,current_company,company,job_title,grad_year',
            'user.employerProfile:profile_id,user_id,company_description',
        ]);

        return Inertia::render('postings/Show', [
            'posting' => [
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
                'company_name' => $this->postingOrganization($posting),
                'company_description' => $posting->user?->employerProfile?->company_description,
                'shared_by' => $this->postingSharer($posting),
                'company_logo_url' => $posting->user?->company_logo_path
                    ? Storage::disk('public')->url($posting->user->company_logo_path)
                    : null,
                'status' => is_string($posting->status) ? $posting->status : $posting->status?->value,
                'rejection_reason' => $posting->rejection_reason,
                'created_at' => $posting->created_at?->toDateTimeString(),
                'expires_at' => $posting->expires_at?->toDateTimeString(),
            ],
        ]);
    }

    /**
     * Display employer postings page.
     */
    public function index(Request $request): Response
    {
        $this->postingExpiryService->expireApprovedPostings();

        $user = $request->user();
        $routePrefix = $this->postingRoutePrefix($user);
        $postingContext = $this->postingContext($user);

        $postings = Posting::query()
            ->where('user_id', $user->id)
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
                'update_url' => route($routePrefix.'.update', $posting),
                'renew_url' => route($routePrefix.'.renew', $posting),
                'delete_url' => route($routePrefix.'.destroy', $posting),
            ]);

        return Inertia::render('employer/Postings', [
            'postings' => $postings,
            'create_url' => route($routePrefix.'.create'),
            'store_url' => route($routePrefix.'.store'),
            'posting_context' => $postingContext,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Display the dedicated posting creation page.
     */
    public function create(Request $request): Response
    {
        $user = $request->user();
        $routePrefix = $this->postingRoutePrefix($user);

        return Inertia::render('employer/CreatePosting', [
            'store_url' => route($routePrefix.'.store'),
            'index_url' => route($routePrefix.'.index'),
            'posting_context' => $this->postingContext($user),
        ]);
    }

    /**
     * Store a new posting.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->ensurePosterApproved($request);

        $validated = $this->validatePosting($request);
        $validated['description'] = PostingDescription::sanitize($validated['description']);

        Posting::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'status' => PostingStatus::Pending->value,
            'rejection_reason' => null,
            'expires_at' => null,
            'renewed_at' => null,
        ]);

        $routePrefix = $this->postingRoutePrefix($request->user());

        return redirect()
            ->route($routePrefix.'.index')
            ->with('status', 'Posting submitted for admin review.');
    }

    /**
     * Update an existing posting.
     */
    public function update(Request $request, Posting $posting): RedirectResponse
    {
        $this->ensurePosterApproved($request);
        abort_unless($posting->user_id === $request->user()->id, 403);

        $validated = $this->validatePosting($request);
        $validated['description'] = PostingDescription::sanitize($validated['description']);

        $posting->update([
            ...$validated,
            'status' => PostingStatus::Pending->value,
            'rejection_reason' => null,
            'expires_at' => null,
        ]);

        return back()->with('status', 'Posting updated and resubmitted for admin review.');
    }

    /**
     * Renew an expired posting by resubmitting it for admin review.
     */
    public function renew(Request $request, Posting $posting): RedirectResponse
    {
        $this->ensurePosterApproved($request);
        $this->postingExpiryService->expireApprovedPostings();
        $posting->refresh();

        abort_unless($posting->user_id === $request->user()->id, 403);
        abort_unless(
            (is_string($posting->status) ? $posting->status : $posting->status?->value) === PostingStatus::Expired->value,
            422,
            'Only expired postings can be renewed.'
        );

        $posting->update([
            'status' => PostingStatus::Pending->value,
            'rejection_reason' => null,
            'expires_at' => null,
            'renewed_at' => now(),
        ]);

        return back()->with('status', 'Posting renewed and resubmitted for admin review.');
    }

    /**
     * Delete a posting.
     */
    public function destroy(Request $request, Posting $posting): RedirectResponse
    {
        $this->ensurePosterApproved($request);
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
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'salary_min' => ['nullable', 'integer', 'min:0', 'required_with:salary_max'],
            'salary_max' => ['nullable', 'integer', 'min:0', 'required_with:salary_min', 'gte:salary_min'],
            'application_url' => ['nullable', 'url', 'max:1000'],
        ]);
    }

    /**
     * Ensure employer account has been approved by admin.
     */
    private function ensurePosterApproved(Request $request): void
    {
        $statusAttribute = $request->user()->status;
        $status = is_string($statusAttribute) ? $statusAttribute : $statusAttribute?->value;

        abort_unless(
            $status === UserStatus::Active->value,
            403,
            'Your account must be approved by admin before posting jobs or internships.'
        );
    }

    /**
     * Resolve posting management route prefix from user role.
     */
    private function postingRoutePrefix(User $user): string
    {
        $role = is_string($user->role) ? $user->role : $user->role->value;

        return $role === 'alumni'
            ? 'alumni.postings'
            : 'employer.postings';
    }

    /**
     * Resolve posting UI context from user role.
     *
     * @return array{role: string, is_alumni: bool}
     */
    private function postingContext(User $user): array
    {
        $role = is_string($user->role) ? $user->role : $user->role->value;

        return [
            'role' => $role,
            'is_alumni' => $role === UserRole::Alumni->value,
        ];
    }

    /**
     * Resolve organization name shown on posting cards/details.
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

    /**
     * Resolve alumni sharer details for alumni-posted opportunities.
     *
     * @return array{name: string, job_title: ?string, company: ?string, graduation_year: mixed}|null
     */
    private function postingSharer(Posting $posting): ?array
    {
        $user = $posting->user;
        if ($user === null) {
            return null;
        }

        $role = is_string($user->role) ? $user->role : $user->role->value;
        if ($role !== UserRole::Alumni->value) {
            return null;
        }

        return [
            'name' => $user->name,
            'job_title' => $user->alumniProfile?->job_title,
            'company' => $user->alumniProfile?->current_company
                ?? $user->alumniProfile?->company,
            'graduation_year' => $user->alumniProfile?->grad_year
                ?? $user->graduation_year,
        ];
    }
}
