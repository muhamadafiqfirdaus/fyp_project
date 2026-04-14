<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Events\MentorshipMessageSent;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use App\Services\PointsLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MentorshipController extends Controller
{
    /**
     * Display mentorship dashboard.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('mentorship/Index', $this->buildDashboardData($request->user()));
    }

    /**
     * Display mentorship requests management page.
     */
    public function requests(Request $request): Response
    {
        return Inertia::render('mentorship/Requests', $this->buildDashboardData($request->user()));
    }

    /**
     * Store a mentorship request from student to alumni.
     */
    public function store(Request $request, PointsLogService $pointsLogService): RedirectResponse
    {
        $user = $request->user();
        $this->ensureRole($user, UserRole::Student);

        $validated = $request->validate([
            'alumni_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'request_message' => ['required', 'string', 'max:2000'],
        ]);

        $alumni = User::query()
            ->where('id', $validated['alumni_id'])
            ->where('role', UserRole::Alumni->value)
            ->where('status', UserStatus::Active->value)
            ->firstOrFail();

        $pendingExists = MentorshipRequest::query()
            ->where('student_id', $user->id)
            ->where('alumni_id', $alumni->id)
            ->where('status', 'pending')
            ->exists();

        if ($pendingExists) {
            return back()->withErrors([
                'alumni_id' => 'You already have a pending request with this alumni.',
            ]);
        }

        $mentorshipRequest = MentorshipRequest::query()->create(
            $this->buildCreatePayload($user, $alumni, $validated['title'], $validated['request_message'])
        );

        $pointsLogService->awardOncePerDay(
            user: $user,
            points: 2,
            action: 'mentorship_request_created',
            contextKey: 'mentorship-request-'.$mentorshipRequest->getKey(),
            description: 'Created mentorship request'
        );

        return back()->with('status', 'Mentorship request sent.');
    }

    /**
     * Update mentorship request status by alumni.
     */
    public function update(Request $request, MentorshipRequest $mentorshipRequest, PointsLogService $pointsLogService): RedirectResponse
    {
        $user = $request->user();
        $this->ensureRole($user, UserRole::Alumni);
        abort_unless($mentorshipRequest->alumni_id === $user->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['accepted', 'rejected'])],
        ]);

        abort_unless($mentorshipRequest->status === 'pending', 422, 'Only pending requests can be updated.');

        $updatePayload = [
            'status' => $validated['status'],
        ];

        if (Schema::hasColumn('mentorship_requests', 'responded_at')) {
            $updatePayload['responded_at'] = now();
        }

        $mentorshipRequest->update($updatePayload);

        if ($validated['status'] === 'accepted') {
            $pointsLogService->awardOncePerDay(
                user: $user,
                points: 2,
                action: 'mentorship_request_accepted',
                contextKey: 'mentorship-request-'.$mentorshipRequest->getKey(),
                description: 'Accepted mentorship request'
            );
        }

        return back()->with('status', 'Mentorship request updated.');
    }

    /**
     * Display mentorship message thread for a request.
     */
    public function messages(Request $request, MentorshipRequest $mentorshipRequest): Response
    {
        $user = $request->user();
        $this->ensureParticipant($user, $mentorshipRequest);

        $mentorshipRequest->loadMissing(['student:id,name,email', 'alumni:id,name,email']);
        $messageOrderColumn = Schema::hasColumn('mentorship_messages', 'created_at')
            ? 'created_at'
            : (Schema::hasColumn('mentorship_messages', 'id') ? 'id' : 'message_id');

        $messages = MentorshipMessage::query()
            ->where('mentorship_request_id', $mentorshipRequest->getKey())
            ->with('sender:id,name')
            ->orderBy($messageOrderColumn)
            ->get()
            ->map(fn (MentorshipMessage $message): array => [
                'id' => $message->id,
                'sender' => [
                    'id' => $message->sender?->id,
                    'name' => $message->sender?->name,
                ],
                'message' => $message->message,
                'created_at' => $message->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('mentorship/Messages', [
            'request' => [
                'id' => $mentorshipRequest->getKey(),
                'status' => $mentorshipRequest->status,
                'student' => [
                    'id' => $mentorshipRequest->student?->id,
                    'name' => $mentorshipRequest->student?->name,
                ],
                'alumni' => [
                    'id' => $mentorshipRequest->alumni?->id,
                    'name' => $mentorshipRequest->alumni?->name,
                ],
            ],
            'messages' => $messages,
            'current_user_id' => $user->id,
            'store_message_url' => route('mentorship.messages.store', $mentorshipRequest),
        ]);
    }

    /**
     * Store a new message in an accepted mentorship request thread.
     */
    public function storeMessage(Request $request, MentorshipRequest $mentorshipRequest, PointsLogService $pointsLogService): RedirectResponse
    {
        $user = $request->user();
        $this->ensureParticipant($user, $mentorshipRequest);
        abort_unless($mentorshipRequest->status === 'accepted', 422, 'Messaging is only available after acceptance.');

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $message = MentorshipMessage::query()->create([
            'mentorship_request_id' => $mentorshipRequest->getKey(),
            'sender_id' => $user->id,
            'message' => $validated['message'],
        ]);

        broadcast(new MentorshipMessageSent($mentorshipRequest, $message));

        $pointsLogService->awardOncePerDay(
            user: $user,
            points: 1,
            action: 'mentorship_message_sent',
            contextKey: 'mentorship-request-'.$mentorshipRequest->getKey(),
            description: 'Sent mentorship message'
        );

        return back();
    }

    /**
     * Build mentorship dashboard data for student/alumni.
     *
     * @return array<string, mixed>
     */
    private function buildDashboardData(User $user): array
    {
        $role = is_string($user->role) ? $user->role : $user->role->value;
        $statusFilter = ['pending', 'accepted', 'rejected'];
        $requestOrderColumn = Schema::hasColumn('mentorship_requests', 'created_at')
            ? 'created_at'
            : $this->resolveRequestKeyColumn();

        $incoming = collect();
        $outgoing = collect();
        $availableAlumni = collect();

        if ($role === UserRole::Student->value) {
            $outgoing = MentorshipRequest::query()
                ->where('student_id', $user->id)
                ->whereIn('status', $statusFilter)
                ->with('alumni:id,name')
                ->latest($requestOrderColumn)
                ->get();

            $availableAlumniQuery = User::query()
                ->where('role', UserRole::Alumni->value)
                ->where('status', UserStatus::Active->value)
                ->where('id', '!=', $user->id)
                ->with('alumniProfile')
                ->orderBy('name')
                ->select(['id', 'name', 'graduation_year']);

            if (Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship')) {
                $availableAlumniQuery->whereHas('alumniProfile', function ($profileQuery): void {
                    $profileQuery->where('is_open_to_mentorship', true);
                });
            }

            $availableAlumni = $availableAlumniQuery
                ->get()
                ->map(function (User $alumni): array {
                    $profile = $alumni->alumniProfile;
                    $graduationYear = $alumni->graduation_year;

                    if ($graduationYear === null && $profile?->grad_year !== null) {
                        $graduationYear = (int) $profile->grad_year;
                    }

                    return [
                        'id' => $alumni->id,
                        'name' => $alumni->name,
                        'faculty' => $profile?->faculty,
                        'industry' => $profile?->industry,
                        'job_title' => $profile?->job_title,
                        'company' => $profile?->current_company ?? $profile?->company,
                        'graduation_year' => $graduationYear,
                        'is_open_to_mentorship' => (bool) ($profile?->is_open_to_mentorship ?? false),
                        'profile_photo_url' => $profile?->profile_photo_path
                            ? Storage::disk('public')->url($profile->profile_photo_path)
                            : null,
                        'show_url' => route('alumni-directory.show', $alumni),
                    ];
                })
                ->values();
        }

        if ($role === UserRole::Alumni->value) {
            $incoming = MentorshipRequest::query()
                ->where('alumni_id', $user->id)
                ->whereIn('status', $statusFilter)
                ->with('student:id,name')
                ->latest($requestOrderColumn)
                ->get();
        }

        return [
            'role' => $role,
            'requests' => [
                'incoming' => $incoming->map(function (MentorshipRequest $request): array {
                    return [
                        'id' => $request->getKey(),
                        'status' => $request->status,
                        'request_message' => $request->request_message ?? $request->reason,
                        'created_at' => $request->created_at?->toDateTimeString(),
                        'student' => [
                            'id' => $request->student?->id,
                            'name' => $request->student?->name,
                        ],
                        'alumni' => [
                            'id' => $request->alumni?->id,
                            'name' => $request->alumni?->name,
                        ],
                        'update_url' => route('mentorship.requests.update', $request),
                        'messages_url' => route('mentorship.messages.show', $request),
                    ];
                })->values(),
                'outgoing' => $outgoing->map(function (MentorshipRequest $request): array {
                    return [
                        'id' => $request->getKey(),
                        'status' => $request->status,
                        'request_message' => $request->request_message ?? $request->reason,
                        'created_at' => $request->created_at?->toDateTimeString(),
                        'student' => [
                            'id' => $request->student?->id,
                            'name' => $request->student?->name,
                        ],
                        'alumni' => [
                            'id' => $request->alumni?->id,
                            'name' => $request->alumni?->name,
                        ],
                        'messages_url' => route('mentorship.messages.show', $request),
                    ];
                })->values(),
            ],
            'available_alumni' => $availableAlumni,
            'store_request_url' => route('mentorship.requests.store'),
        ];
    }

    /**
     * Build create payload for new and legacy mentorship schemas.
     *
     * @return array<string, mixed>
     */
    private function buildCreatePayload(User $student, User $alumni, string $title, string $requestMessage): array
    {
        $payload = [
            'student_id' => $student->id,
            'alumni_id' => $alumni->id,
            'status' => 'pending',
        ];

        if (Schema::hasColumn('mentorship_requests', 'request_message')) {
            $payload['request_message'] = $requestMessage;
        }

        if (Schema::hasColumn('mentorship_requests', 'reason')) {
            $payload['reason'] = $requestMessage;
        }

        if (Schema::hasColumn('mentorship_requests', 'topic')) {
            $payload['topic'] = Str::limit($title, 200, '');
        } elseif (Schema::hasColumn('mentorship_requests', 'request_message')) {
            // Keep title information even if dedicated topic field doesn't exist.
            $payload['request_message'] = $title."\n\n".$requestMessage;
        }

        if (Schema::hasColumn('mentorship_requests', 'requested_at')) {
            $payload['requested_at'] = now();
        }

        return $payload;
    }

    /**
     * Resolve mentorship request key column between legacy and new schema.
     */
    private function resolveRequestKeyColumn(): string
    {
        return Schema::hasColumn('mentorship_requests', 'id') ? 'id' : 'request_id';
    }

    /**
     * Ensure current user has required role.
     */
    private function ensureRole(User $user, UserRole $expectedRole): void
    {
        $role = is_string($user->role) ? $user->role : $user->role->value;
        abort_unless($role === $expectedRole->value, 403);
    }

    /**
     * Ensure user belongs to mentorship request participants.
     */
    private function ensureParticipant(User $user, MentorshipRequest $mentorshipRequest): void
    {
        abort_unless(
            $mentorshipRequest->student_id === $user->id || $mentorshipRequest->alumni_id === $user->id,
            403
        );
    }
}
