<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MentorshipController extends Controller
{
    /**
     * Display mentorship dashboard for students and alumni.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $this->roleValue($user);

        abort_unless(in_array($role, [UserRole::Student->value, UserRole::Alumni->value], true), 403);

        $incoming = [];
        $outgoing = [];
        $availableAlumni = [];
        $hasMentorshipAvailabilityColumn = Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship');

        if ($role === UserRole::Student->value) {
            $outgoing = MentorshipRequest::query()
                ->where('student_id', $user->id)
                ->with(['student:id,name', 'alumni:id,name'])
                ->latest($this->requestOrderColumn())
                ->get()
                ->map(fn (MentorshipRequest $item): array => $this->serializeRequest($item, $role))
                ->all();

            $availableAlumniQuery = User::query()
                ->where('role', UserRole::Alumni->value)
                ->where('status', UserStatus::Active->value)
                ->with('alumniProfile')
                ->orderBy('name');

            if ($hasMentorshipAvailabilityColumn) {
                $availableAlumniQuery->whereHas('alumniProfile', fn ($query) => $query->where('is_open_to_mentorship', true));
            } else {
                $availableAlumniQuery->whereHas('alumniProfile');
            }

            $availableAlumni = $availableAlumniQuery->get()
                ->map(fn (User $alumni): array => [
                    'id' => $alumni->id,
                    'name' => $alumni->name,
                    'faculty' => $alumni->alumniProfile?->faculty,
                    'industry' => $alumni->alumniProfile?->industry,
                    'job_title' => $alumni->alumniProfile?->job_title,
                    'company' => $alumni->alumniProfile?->current_company ?? $alumni->alumniProfile?->company,
                    'graduation_year' => $alumni->graduation_year ? (int) $alumni->graduation_year : null,
                    'is_open_to_mentorship' => $hasMentorshipAvailabilityColumn
                        ? (bool) ($alumni->alumniProfile?->is_open_to_mentorship ?? false)
                        : true,
                    'profile_photo_url' => $alumni->alumniProfile?->profile_photo_path
                        ? Storage::disk('public')->url($alumni->alumniProfile->profile_photo_path)
                        : null,
                    'show_url' => route('alumni-directory.show', $alumni),
                ])
                ->all();
        }

        if ($role === UserRole::Alumni->value) {
            $incoming = MentorshipRequest::query()
                ->where('alumni_id', $user->id)
                ->with(['student:id,name', 'alumni:id,name'])
                ->latest($this->requestOrderColumn())
                ->get()
                ->map(fn (MentorshipRequest $item): array => $this->serializeRequest($item, $role))
                ->all();
        }

        return Inertia::render('mentorship/Index', [
            'role' => $role,
            'requests' => [
                'incoming' => $incoming,
                'outgoing' => $outgoing,
            ],
            'available_alumni' => $availableAlumni,
            'store_request_url' => route('mentorship.requests.store'),
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Store a mentorship request from a student to an alumni mentor.
     */
    public function store(Request $request): RedirectResponse
    {
        $student = $request->user();
        abort_unless($this->roleValue($student) === UserRole::Student->value, 403);

        $validated = $request->validate([
            'alumni_id' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'request_message' => ['required', 'string', 'max:2000'],
        ]);

        $alumni = User::query()
            ->whereKey($validated['alumni_id'])
            ->where('role', UserRole::Alumni->value)
            ->where('status', UserStatus::Active->value)
            ->with('alumniProfile')
            ->firstOrFail();

        $hasMentorshipAvailabilityColumn = Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship');
        if ($hasMentorshipAvailabilityColumn && ! (bool) ($alumni->alumniProfile?->is_open_to_mentorship ?? false)) {
            throw ValidationException::withMessages([
                'alumni_id' => 'This alumni is currently not open to mentorship requests.',
            ]);
        }

        $hasPendingRequest = MentorshipRequest::query()
            ->where('student_id', $student->id)
            ->where('alumni_id', $alumni->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingRequest) {
            throw ValidationException::withMessages([
                'alumni_id' => 'You already have a pending request with this mentor.',
            ]);
        }

        $payload = [
            'student_id' => $student->id,
            'alumni_id' => $alumni->id,
            'status' => 'pending',
        ];

        if (Schema::hasColumn('mentorship_requests', 'title')) {
            $payload['title'] = $validated['title'];
        }

        if (Schema::hasColumn('mentorship_requests', 'topic')) {
            $payload['topic'] = $validated['title'];
        }

        if (Schema::hasColumn('mentorship_requests', 'request_message')) {
            $payload['request_message'] = $validated['request_message'];
        }

        if (Schema::hasColumn('mentorship_requests', 'reason')) {
            $payload['reason'] = $validated['request_message'];
        }

        if (Schema::hasColumn('mentorship_requests', 'requested_at')) {
            $payload['requested_at'] = now();
        }

        MentorshipRequest::query()->create($payload);

        return back()->with('status', 'Mentorship request sent.');
    }

    /**
     * Update request status (accepted/rejected) by the assigned alumni.
     */
    public function update(Request $request, MentorshipRequest $mentorshipRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->roleValue($user) === UserRole::Alumni->value, 403);
        abort_unless($mentorshipRequest->alumni_id === $user->id, 403);
        abort_unless($mentorshipRequest->status === 'pending', 422);

        $validated = $request->validate([
            'status' => ['required', 'in:accepted,rejected'],
        ]);

        $updates = ['status' => $validated['status']];

        if (Schema::hasColumn('mentorship_requests', 'responded_at')) {
            $updates['responded_at'] = now();
        }

        $mentorshipRequest->update($updates);

        return back()->with('status', 'Mentorship request updated.');
    }

    /**
     * Display mentorship conversation for accepted requests.
     */
    public function messages(Request $request, MentorshipRequest $mentorshipRequest): Response
    {
        $user = $request->user();
        abort_unless($this->isParticipant($mentorshipRequest, $user->id), 403);
        abort_unless($mentorshipRequest->status === 'accepted', 403);

        $mentorshipRequest->loadMissing(['student:id,name', 'alumni:id,name']);

        $messages = $mentorshipRequest->messages()
            ->with('sender:id,name')
            ->oldest($this->messageOrderColumn())
            ->get()
            ->map(fn (MentorshipMessage $message): array => [
                'id' => (int) $message->getKey(),
                'message' => $message->message,
                'created_at' => $message->created_at?->toDateTimeString() ?? $message->getAttribute('sent_at'),
                'sender' => [
                    'id' => $message->sender?->id,
                    'name' => $message->sender?->name,
                ],
            ])
            ->all();

        return Inertia::render('mentorship/Messages', [
            'request' => [
                'id' => (int) $mentorshipRequest->getKey(),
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
     * Store a new conversation message for accepted mentorship requests.
     */
    public function storeMessage(Request $request, MentorshipRequest $mentorshipRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->isParticipant($mentorshipRequest, $user->id), 403);
        abort_unless($mentorshipRequest->status === 'accepted', 403);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $payload = [
            'sender_id' => $user->id,
            'message' => $validated['message'],
        ];

        if (Schema::hasColumn('mentorship_messages', 'mentorship_request_id')) {
            $payload['mentorship_request_id'] = $mentorshipRequest->getKey();
        }

        if (Schema::hasColumn('mentorship_messages', 'request_id')) {
            $payload['request_id'] = $mentorshipRequest->getKey();
        }

        if (Schema::hasColumn('mentorship_messages', 'sent_at')) {
            $payload['sent_at'] = now();
        }

        MentorshipMessage::query()->create($payload);

        return back();
    }

    /**
     * Normalize request payload shape for frontend.
     *
     * @return array<string, mixed>
     */
    private function serializeRequest(MentorshipRequest $request, string $viewerRole): array
    {
        return [
            'id' => (int) $request->getKey(),
            'status' => $request->status,
            'title' => $request->title ?? $request->topic,
            'request_message' => $request->request_message ?? $request->reason,
            'created_at' => $request->created_at?->toDateTimeString() ?? $request->getAttribute('requested_at'),
            'student' => [
                'id' => $request->student?->id,
                'name' => $request->student?->name,
            ],
            'alumni' => [
                'id' => $request->alumni?->id,
                'name' => $request->alumni?->name,
            ],
            'update_url' => $viewerRole === UserRole::Alumni->value
                ? route('mentorship.requests.update', $request)
                : null,
            'messages_url' => route('mentorship.messages.show', $request),
        ];
    }

    /**
     * Check whether the given user participates in the request.
     */
    private function isParticipant(MentorshipRequest $request, int $userId): bool
    {
        return $request->student_id === $userId || $request->alumni_id === $userId;
    }

    /**
     * Resolve request ordering column based on schema.
     */
    private function requestOrderColumn(): string
    {
        if (Schema::hasColumn('mentorship_requests', 'created_at')) {
            return 'created_at';
        }

        if (Schema::hasColumn('mentorship_requests', 'requested_at')) {
            return 'requested_at';
        }

        return Schema::hasColumn('mentorship_requests', 'id') ? 'id' : 'request_id';
    }

    /**
     * Resolve message ordering column based on schema.
     */
    private function messageOrderColumn(): string
    {
        if (Schema::hasColumn('mentorship_messages', 'created_at')) {
            return 'created_at';
        }

        if (Schema::hasColumn('mentorship_messages', 'sent_at')) {
            return 'sent_at';
        }

        return Schema::hasColumn('mentorship_messages', 'id') ? 'id' : 'message_id';
    }

    /**
     * Resolve role value from casted enum or scalar.
     */
    private function roleValue(User $user): string
    {
        $role = $user->role;

        return is_string($role) ? $role : $role->value;
    }
}

