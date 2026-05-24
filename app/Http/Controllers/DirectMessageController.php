<?php

namespace App\Http\Controllers;

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\DirectMessage;
use App\Models\Posting;
use App\Models\User;
use App\Notifications\DirectMessageReceived;
use App\Services\NotificationReadService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DirectMessageController extends Controller
{
    /**
     * Display the direct messages inbox.
     */
    public function index(Request $request): Response
    {
        return $this->renderInbox($request->user());
    }

    /**
     * Display a selected direct conversation.
     */
    public function show(Request $request, Conversation $conversation): Response
    {
        $user = $request->user();

        abort_unless($this->isParticipant($conversation, $user->id), 403);

        $this->markAsRead($conversation, $user->id);
        app(NotificationReadService::class)->markDirectMessagesRead($user, $conversation->id);

        return $this->renderInbox($user, $conversation);
    }

    /**
     * Start or open a direct conversation from an alumni profile or posting.
     */
    public function start(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'context_type' => ['required', 'in:alumni,posting'],
            'alumni_id' => ['required_if:context_type,alumni', 'integer', 'exists:users,id'],
            'posting_id' => ['required_if:context_type,posting', 'integer', 'exists:postings,id'],
        ]);

        [$target, $type, $subject] = match ($validated['context_type']) {
            'alumni' => $this->resolveAlumniTarget($user, (int) $validated['alumni_id']),
            'posting' => $this->resolvePostingTarget($user, (int) $validated['posting_id']),
        };

        $conversation = $this->firstOrCreateConversation($user, $target, $type, $subject);

        $this->markAsRead($conversation, $user->id);

        return redirect()->route('messages.show', $conversation);
    }

    /**
     * Store a message in a direct conversation.
     */
    public function store(Request $request, Conversation $conversation): RedirectResponse
    {
        $user = $request->user();

        abort_unless($this->isParticipant($conversation, $user->id), 403);

        $validated = $request->validate([
            'body' => ['nullable', 'required_without:attachment', 'string', 'max:4000'],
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
                    'direct-message-attachments/'.$conversation->id,
                    'local'
                ),
                'attachment_original_name' => $attachment->getClientOriginalName(),
                'attachment_mime_type' => $attachment->getClientMimeType(),
                'attachment_size' => $attachment->getSize(),
            ];
        }

        $message = DirectMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'body' => trim((string) ($validated['body'] ?? '')),
            ...$attachmentPayload,
        ]);

        $conversation->touch();
        $this->markAsRead($conversation, $user->id);

        $recipientIds = $conversation->participants()
            ->where('user_id', '!=', $user->id)
            ->pluck('user_id');

        if ($recipientIds->isNotEmpty()) {
            User::query()
                ->whereIn('id', $recipientIds)
                ->get()
                ->each(fn (User $recipient) => $recipient->notify(
                    new DirectMessageReceived($conversation, $message, $user)
                ));
        }

        return redirect()->route('messages.show', $conversation);
    }

    /**
     * Download a direct message attachment after participant authorization.
     */
    public function downloadAttachment(
        Request $request,
        Conversation $conversation,
        DirectMessage $message
    ): StreamedResponse {
        $user = $request->user();

        abort_unless($message->conversation_id === $conversation->id, 404);
        abort_unless($this->isParticipant($conversation, $user->id), 403);
        abort_unless($message->attachment_path !== null, 404);
        abort_unless(Storage::disk('local')->exists($message->attachment_path), 404);

        return Storage::disk('local')->response(
            $message->attachment_path,
            $message->attachment_original_name ?? 'attachment'
        );
    }

    /**
     * Resolve an alumni directory direct-message target.
     *
     * @return array{0:User,1:string,2:Model|null}
     */
    private function resolveAlumniTarget(User $user, int $alumniId): array
    {
        abort_unless(
            in_array($user->roleValue(), [UserRole::Student->value, UserRole::Alumni->value], true),
            403
        );

        if ($user->id === $alumniId) {
            throw ValidationException::withMessages([
                'alumni_id' => 'You cannot start a direct conversation with yourself.',
            ]);
        }

        $target = User::query()
            ->whereKey($alumniId)
            ->where('role', UserRole::Alumni->value)
            ->where('status', UserStatus::Active->value)
            ->firstOrFail();

        return [$target, 'direct', null];
    }

    /**
     * Resolve a posting owner direct-message target.
     *
     * @return array{0:User,1:string,2:Model|null}
     */
    private function resolvePostingTarget(User $user, int $postingId): array
    {
        abort_unless(
            in_array($user->roleValue(), [UserRole::Student->value, UserRole::Alumni->value], true),
            403
        );

        $posting = Posting::query()
            ->whereKey($postingId)
            ->where('status', PostingStatus::Approved->value)
            ->where(function ($query): void {
                $query
                    ->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->with('user')
            ->firstOrFail();

        $target = $posting->user;

        abort_unless($target !== null && $target->statusValue() === UserStatus::Active->value, 404);

        if ($user->id === $target->id) {
            throw ValidationException::withMessages([
                'posting_id' => 'You cannot start a direct conversation with your own posting.',
            ]);
        }

        return [$target, 'posting', $posting];
    }

    /**
     * Find an existing two-person conversation or create a new one.
     */
    private function firstOrCreateConversation(
        User $user,
        User $target,
        string $type,
        ?Model $subject
    ): Conversation {
        $subjectType = $subject?->getMorphClass();
        $subjectId = $subject?->getKey();

        $conversation = Conversation::query()
            ->where('type', $type)
            ->when(
                $subject === null,
                fn ($query) => $query->whereNull('subject_type')->whereNull('subject_id'),
                fn ($query) => $query
                    ->where('subject_type', $subjectType)
                    ->where('subject_id', $subjectId)
            )
            ->whereHas('participants', fn ($query) => $query->where('user_id', $user->id))
            ->whereHas('participants', fn ($query) => $query->where('user_id', $target->id))
            ->first();

        if ($conversation !== null) {
            return $conversation;
        }

        return DB::transaction(function () use ($type, $subjectType, $subjectId, $user, $target): Conversation {
            $conversation = Conversation::query()->create([
                'type' => $type,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
            ]);

            $conversation->participants()->createMany([
                ['user_id' => $user->id, 'last_read_at' => now()],
                ['user_id' => $target->id],
            ]);

            return $conversation;
        });
    }

    /**
     * Render the direct messages inbox with an optional selected conversation.
     */
    private function renderInbox(User $user, ?Conversation $selected = null): Response
    {
        $conversations = Conversation::query()
            ->whereHas('participants', fn ($query) => $query->where('user_id', $user->id))
            ->with([
                'latestMessage.sender:id,name',
                'participants.user:id,name,role',
                'subject',
            ])
            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')
            ->latest('updated_at')
            ->get();

        $selectedConversation = null;
        $messages = [];

        if ($selected !== null) {
            $selected->loadMissing([
                'participants.user:id,name,role',
                'subject',
            ]);

            $selectedConversation = $this->serializeConversation($selected, $user);
            $messages = $selected->messages()
                ->with([
                    'sender:id,name,role,company_logo_path',
                    'sender.studentProfile:profile_id,user_id,profile_photo_path',
                    'sender.alumniProfile:profile_id,user_id,profile_photo_path',
                    'sender.employerProfile:profile_id,user_id,profile_photo_path',
                ])
                ->oldest('created_at')
                ->get()
                ->map(fn (DirectMessage $message): array => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'attachment' => $this->serializeAttachment($message),
                    'created_at' => $message->created_at?->toDateTimeString(),
                    'sender' => [
                        'id' => $message->sender?->id,
                        'name' => $message->sender?->name,
                        'avatar' => $message->sender !== null
                            ? $this->avatarUrl($message->sender)
                            : null,
                    ],
                ])
                ->all();
        }

        return Inertia::render('messages/Index', [
            'conversations' => $conversations
                ->map(fn (Conversation $conversation): array => $this->serializeConversation($conversation, $user))
                ->values()
                ->all(),
            'selected_conversation' => $selectedConversation,
            'messages' => $messages,
            'current_user_id' => $user->id,
            'start_url' => route('messages.start'),
        ]);
    }

    /**
     * Serialize an inbox conversation for the frontend.
     *
     * @return array<string, mixed>
     */
    private function serializeConversation(Conversation $conversation, User $viewer): array
    {
        $otherParticipant = $conversation->participants
            ->first(fn (ConversationParticipant $participant): bool => $participant->user_id !== $viewer->id);
        $viewerParticipant = $conversation->participants
            ->first(fn (ConversationParticipant $participant): bool => $participant->user_id === $viewer->id);
        $latestMessage = $conversation->latestMessage;

        return [
            'id' => $conversation->id,
            'type' => $conversation->type,
            'title' => $otherParticipant?->user?->name ?? 'Conversation',
            'participant_role' => $otherParticipant?->user?->roleValue(),
            'context_label' => $this->contextLabel($conversation),
            'context_title' => $this->contextTitle($conversation),
            'latest_message' => $this->latestMessagePreview($latestMessage),
            'latest_message_at' => $latestMessage?->created_at?->toDateTimeString(),
            'unread_count' => $this->unreadCount($conversation, $viewer, $viewerParticipant),
            'show_url' => route('messages.show', $conversation),
            'store_url' => route('messages.store', $conversation),
        ];
    }

    /**
     * Serialize a message attachment for the frontend.
     *
     * @return array<string, mixed>|null
     */
    private function serializeAttachment(DirectMessage $message): ?array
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
            'download_url' => route('messages.attachments.show', [$message->conversation_id, $message]),
        ];
    }

    /**
     * Resolve the best available public avatar URL for a user.
     */
    private function avatarUrl(User $user): ?string
    {
        $profilePhotoPath = $user->studentProfile?->profile_photo_path
            ?? $user->alumniProfile?->profile_photo_path
            ?? $user->employerProfile?->profile_photo_path
            ?? $user->company_logo_path;

        return $profilePhotoPath !== null
            ? Storage::disk('public')->url($profilePhotoPath)
            : null;
    }

    /**
     * Resolve the inbox preview for the latest message.
     */
    private function latestMessagePreview(?DirectMessage $message): ?string
    {
        if ($message === null) {
            return null;
        }

        if (trim($message->body) !== '') {
            return $message->body;
        }

        if ($message->attachment_original_name !== null) {
            return 'Attachment: '.$message->attachment_original_name;
        }

        return null;
    }

    /**
     * Resolve a short context label.
     */
    private function contextLabel(Conversation $conversation): string
    {
        return match ($conversation->type) {
            'posting' => 'Job & internship',
            default => 'Direct message',
        };
    }

    /**
     * Resolve the human-readable context title.
     */
    private function contextTitle(Conversation $conversation): ?string
    {
        if ($conversation->subject instanceof Posting) {
            return $conversation->subject->title;
        }

        return null;
    }

    /**
     * Count unread messages for the current viewer.
     */
    private function unreadCount(
        Conversation $conversation,
        User $viewer,
        ?ConversationParticipant $participant
    ): int {
        $query = $conversation->messages()
            ->where('sender_id', '!=', $viewer->id);

        if ($participant?->last_read_at !== null) {
            $query->where('created_at', '>', $participant->last_read_at);
        }

        return $query->count();
    }

    /**
     * Check whether the user is a direct conversation participant.
     */
    private function isParticipant(Conversation $conversation, int $userId): bool
    {
        return $conversation->participants()
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Mark a direct conversation as read for the current viewer.
     */
    private function markAsRead(Conversation $conversation, int $userId): void
    {
        $conversation->participants()
            ->where('user_id', $userId)
            ->update(['last_read_at' => now()]);
    }
}
