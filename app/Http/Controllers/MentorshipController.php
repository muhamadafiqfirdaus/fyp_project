<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use App\Notifications\MentorshipCancelled;
use App\Notifications\MentorshipCompleted;
use App\Notifications\MentorshipCompletionRequested;
use App\Notifications\MentorshipMessageReceived;
use App\Notifications\MentorshipRequestAccepted;
use App\Notifications\MentorshipRequestReceived;
use App\Notifications\MentorshipRequestRejected;
use App\Services\NotificationReadService;
use App\Services\PointsLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MentorshipController extends Controller
{
    /**
     * Display mentorship dashboard for students and alumni.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $role = $user->roleValue();

        abort_unless(in_array($role, [UserRole::Student->value, UserRole::Alumni->value], true), 403);

        // Clear all state-change notifications when the viewer opens the dashboard.
        DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey())
            ->whereNull('read_at')
            ->whereIn('type', [
                MentorshipRequestReceived::class,
                MentorshipRequestAccepted::class,
                MentorshipRequestRejected::class,
                MentorshipCompletionRequested::class,
                MentorshipCompleted::class,
            ])
            ->update(['read_at' => now()]);

        $incoming = [];
        $outgoing = [];
        $availableAlumni = [];
        $hasMentorshipAvailabilityColumn = Schema::hasColumn('alumni_profiles', 'is_open_to_mentorship');

        if ($role === UserRole::Student->value) {
            $outgoing = MentorshipRequest::query()
                ->where('student_id', $user->id)
                ->with([
                    'student:id,name',
                    'student.studentProfile:profile_id,user_id,profile_photo_path',
                    'alumni:id,name',
                    'alumni.alumniProfile:profile_id,user_id,profile_photo_path',
                    'cancelledBy:id,name',
                ])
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
                ->with([
                    'student:id,name',
                    'student.studentProfile:profile_id,user_id,profile_photo_path',
                    'alumni:id,name',
                    'alumni.alumniProfile:profile_id,user_id,profile_photo_path',
                    'cancelledBy:id,name',
                ])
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
        abort_unless($student->roleValue() === UserRole::Student->value, 403);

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

        $created = MentorshipRequest::query()->create($payload);

        $alumni->notify(new MentorshipRequestReceived($created));

        return back()->with('status', 'Mentorship request sent.');
    }

    /**
     * Update request status through the student/alumni mentorship workflow.
     */
    public function update(
        Request $request,
        MentorshipRequest $mentorshipRequest,
        PointsLogService $pointsLogService
    ): RedirectResponse {
        $user = $request->user();
        $role = $user->roleValue();

        $validated = $request->validate([
            'status' => ['required', 'in:accepted,rejected,completion_pending,completed,cancelled'],
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $targetStatus = $validated['status'];
        $validTransition = false;

        if ($role === UserRole::Alumni->value) {
            abort_unless($mentorshipRequest->alumni_id === $user->id, 403);

            $validTransition = match ($mentorshipRequest->status) {
                'pending' => in_array($targetStatus, ['accepted', 'rejected'], true),
                'accepted' => in_array($targetStatus, ['completion_pending', 'cancelled'], true),
                'completion_pending' => $targetStatus === 'cancelled',
                default => false,
            };
        }

        if ($role === UserRole::Student->value) {
            abort_unless($mentorshipRequest->student_id === $user->id, 403);

            $validTransition = match ($mentorshipRequest->status) {
                'completion_pending' => in_array($targetStatus, ['completed', 'cancelled'], true),
                'accepted' => $targetStatus === 'cancelled',
                default => false,
            };
        }

        abort_unless($validTransition, 422);

        $updates = ['status' => $targetStatus];

        if (
            in_array($targetStatus, ['accepted', 'rejected'], true)
            && Schema::hasColumn('mentorship_requests', 'responded_at')
        ) {
            $updates['responded_at'] = now();
        }

        if ($targetStatus === 'cancelled') {
            $updates['cancelled_by'] = $user->id;
            $updates['cancelled_at'] = now();
            $updates['cancellation_reason'] = $validated['cancellation_reason'] ?? null;
        }

        $mentorshipRequest->update($updates);

        if ($targetStatus === 'accepted') {
            $pointsLogService->awardOnce(
                user: $user,
                points: 10,
                action: 'mentorship_accepted',
                contextKey: 'mentorship-'.$mentorshipRequest->getKey(),
                description: 'Accepted mentorship request'
            );

            $mentorshipRequest->loadMissing('student');

            if ($mentorshipRequest->student !== null) {
                $mentorshipRequest->student->notify(new MentorshipRequestAccepted($mentorshipRequest));
            }
        }

        if ($targetStatus === 'rejected') {
            $mentorshipRequest->loadMissing('student');

            if ($mentorshipRequest->student !== null) {
                $mentorshipRequest->student->notify(new MentorshipRequestRejected($mentorshipRequest));
            }
        }

        if ($targetStatus === 'completion_pending') {
            $mentorshipRequest->loadMissing('student');

            if ($mentorshipRequest->student !== null) {
                $mentorshipRequest->student->notify(new MentorshipCompletionRequested($mentorshipRequest));
            }
        }

        if ($targetStatus === 'completed') {
            $mentorshipRequest->loadMissing('alumni');

            abort_unless($mentorshipRequest->alumni !== null, 422);

            $pointsLogService->awardOnce(
                user: $mentorshipRequest->alumni,
                points: 25,
                action: 'mentorship_completed',
                contextKey: 'mentorship-'.$mentorshipRequest->getKey(),
                description: 'Student confirmed completed mentorship'
            );

            $mentorshipRequest->alumni->notify(new MentorshipCompleted($mentorshipRequest));
        }

        if ($targetStatus === 'cancelled') {
            $mentorshipRequest->loadMissing(['student', 'alumni']);

            $counterpart = $mentorshipRequest->student_id === $user->id
                ? $mentorshipRequest->alumni
                : $mentorshipRequest->student;

            if ($counterpart !== null) {
                $counterpart->notify(new MentorshipCancelled($mentorshipRequest, $user));
            }
        }

        return back()->with('status', 'Mentorship request updated.');
    }

    /**
     * Display mentorship conversation for active or completed requests.
     */
    public function messages(Request $request, MentorshipRequest $mentorshipRequest): Response
    {
        $user = $request->user();
        abort_unless($this->isParticipant($mentorshipRequest, $user->id), 403);
        abort_unless(
            in_array($mentorshipRequest->status, ['accepted', 'completion_pending', 'completed', 'cancelled'], true),
            403
        );

        app(NotificationReadService::class)->markMentorshipMessagesRead($user, (int) $mentorshipRequest->getKey());

        $mentorshipRequest->loadMissing([
            'student:id,name',
            'student.studentProfile:profile_id,user_id,profile_photo_path',
            'alumni:id,name',
            'alumni.alumniProfile:profile_id,user_id,profile_photo_path',
        ]);

        $messages = $mentorshipRequest->messages()
            ->with([
                'sender:id,name',
                'sender.studentProfile:profile_id,user_id,profile_photo_path',
                'sender.alumniProfile:profile_id,user_id,profile_photo_path',
            ])
            ->oldest($this->messageOrderColumn())
            ->get()
            ->map(fn (MentorshipMessage $message): array => [
                'id' => (int) $message->getKey(),
                'message' => $message->message,
                'attachment' => $this->serializeMessageAttachment($message),
                'created_at' => $message->created_at?->toDateTimeString() ?? $message->getAttribute('sent_at'),
                'sender' => [
                    'id' => $message->sender?->id,
                    'name' => $message->sender?->name,
                    'avatar' => $message->sender !== null
                        ? $this->avatarUrl($message->sender)
                        : null,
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
                    'avatar' => $mentorshipRequest->student !== null
                        ? $this->avatarUrl($mentorshipRequest->student)
                        : null,
                ],
                'alumni' => [
                    'id' => $mentorshipRequest->alumni?->id,
                    'name' => $mentorshipRequest->alumni?->name,
                    'avatar' => $mentorshipRequest->alumni !== null
                        ? $this->avatarUrl($mentorshipRequest->alumni)
                        : null,
                ],
            ],
            'messages' => $messages,
            'current_user_id' => $user->id,
            'store_message_url' => route('mentorship.messages.store', $mentorshipRequest),
        ]);
    }

    /**
     * Store a new conversation message for active mentorship requests.
     */
    public function storeMessage(Request $request, MentorshipRequest $mentorshipRequest): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->isParticipant($mentorshipRequest, $user->id), 403);
        abort_unless(in_array($mentorshipRequest->status, ['accepted', 'completion_pending'], true), 403);

        $validated = $request->validate([
            'message' => ['nullable', 'required_without:attachment', 'string', 'max:4000'],
            'attachment' => [
                'nullable',
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,webp,pdf,doc,docx,txt',
            ],
        ]);

        $attachment = $request->file('attachment');
        $attachmentPayload = [];

        if ($attachment !== null) {
            $attachmentPayload = [
                'attachment_path' => $attachment->store(
                    'mentorship-message-attachments/'.$mentorshipRequest->getKey(),
                    'local'
                ),
                'attachment_original_name' => $attachment->getClientOriginalName(),
                'attachment_mime_type' => $attachment->getClientMimeType(),
                'attachment_size' => $attachment->getSize(),
            ];
        }

        $payload = [
            'sender_id' => $user->id,
            'message' => trim((string) ($validated['message'] ?? '')),
            ...$attachmentPayload,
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

        $created = MentorshipMessage::query()->create($payload);

        $recipientId = $mentorshipRequest->student_id === $user->id
            ? $mentorshipRequest->alumni_id
            : $mentorshipRequest->student_id;

        $recipient = User::query()->find($recipientId);

        if ($recipient !== null) {
            $recipient->notify(new MentorshipMessageReceived($mentorshipRequest, $created, $user));
        }

        return back();
    }

    /**
     * Download a mentorship message attachment after participant authorization.
     */
    public function downloadMessageAttachment(
        Request $request,
        MentorshipRequest $mentorshipRequest,
        MentorshipMessage $message
    ): StreamedResponse {
        $user = $request->user();
        $requestForeignKey = $this->mentorshipMessageRequestForeignKey();

        abort_unless((int) $message->getAttribute($requestForeignKey) === (int) $mentorshipRequest->getKey(), 404);
        abort_unless($this->isParticipant($mentorshipRequest, $user->id), 403);
        abort_unless($message->attachment_path !== null, 404);
        abort_unless(Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->response(
            $message->attachment_path,
            $message->attachment_original_name ?? 'attachment'
        );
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
                'avatar' => $request->student !== null
                    ? $this->avatarUrl($request->student)
                    : null,
            ],
            'alumni' => [
                'id' => $request->alumni?->id,
                'name' => $request->alumni?->name,
                'avatar' => $request->alumni !== null
                    ? $this->avatarUrl($request->alumni)
                    : null,
            ],
            'cancelled_by_name' => $request->status === 'cancelled'
                ? ($request->cancelledBy?->name ?? 'Deleted user')
                : null,
            'cancelled_at' => $request->cancelled_at?->toDateTimeString(),
            'cancellation_reason' => $request->cancellation_reason,
            'update_url' => $this->updateUrlFor($request, $viewerRole),
            'messages_url' => route('mentorship.messages.show', $request),
        ];
    }

    /**
     * Resolve the best available public avatar URL for a mentorship participant.
     */
    private function avatarUrl(User $user): ?string
    {
        $profilePhotoPath = $user->studentProfile?->profile_photo_path
            ?? $user->alumniProfile?->profile_photo_path;

        return $profilePhotoPath !== null
            ? Storage::disk('public')->url($profilePhotoPath)
            : null;
    }

    /**
     * Serialize a mentorship attachment for the frontend.
     *
     * @return array<string, mixed>|null
     */
    private function serializeMessageAttachment(MentorshipMessage $message): ?array
    {
        if ($message->attachment_path === null) {
            return null;
        }

        $mimeType = $message->attachment_mime_type;

        return [
            'name' => $message->attachment_original_name ?? 'Attachment',
            'mime_type' => $mimeType,
            'size' => $message->attachment_size,
            'is_image' => is_string($mimeType) && str_starts_with($mimeType, 'image/'),
            'is_pdf' => $mimeType === 'application/pdf',
            'download_url' => route('mentorship.messages.attachments.show', [
                $message->getAttribute($this->mentorshipMessageRequestForeignKey()),
                $message,
            ]),
        ];
    }

    /**
     * Resolve the status update URL for the current viewer.
     */
    private function updateUrlFor(MentorshipRequest $request, string $viewerRole): ?string
    {
        if (
            $viewerRole === UserRole::Alumni->value
            && in_array($request->status, ['pending', 'accepted'], true)
        ) {
            return route('mentorship.requests.update', $request);
        }

        if (
            $viewerRole === UserRole::Student->value
            && $request->status === 'completion_pending'
        ) {
            return route('mentorship.requests.update', $request);
        }

        return null;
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
     * Resolve mentorship message request foreign key for modern and legacy schemas.
     */
    private function mentorshipMessageRequestForeignKey(): string
    {
        return Schema::hasColumn('mentorship_messages', 'mentorship_request_id')
            ? 'mentorship_request_id'
            : 'request_id';
    }
}
