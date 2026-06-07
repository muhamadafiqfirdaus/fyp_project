<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Display published events for students and alumni.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        $events = Event::query()
            ->where('status', EventStatus::Published->value)
            ->withCount('registrations')
            ->withExists([
                'registrations as is_registered' => fn ($query) => $query
                    ->where('user_id', $user->id),
            ])
            ->latest('starts_at')
            ->get()
            ->map(function (Event $event) use ($user): array {
                return [
                    'id' => $event->getKey(),
                    'title' => $event->title,
                    'description' => $event->description,
                    'mode' => is_string($event->mode) ? $event->mode : $event->mode?->value,
                    'starts_at' => $event->starts_at?->toDateTimeString(),
                    'ends_at' => $event->ends_at?->toDateTimeString(),
                    'capacity' => $event->capacity,
                    'location' => $event->location,
                    'latitude' => $event->latitude,
                    'longitude' => $event->longitude,
                    'meeting_url' => $this->visibleMeetingUrl(
                        $event,
                        (bool) $event->getAttribute('is_registered')
                    ),
                    'poster_url' => $event->poster_path ? Storage::disk('public')->url($event->poster_path) : null,
                    'attendees_count' => $event->registrations_count,
                    'slots_left' => $event->capacity === null ? null : max($event->capacity - $event->registrations_count, 0),
                    'is_full' => $event->capacity !== null && $event->registrations_count >= $event->capacity,
                    'is_registered' => (bool) $event->getAttribute('is_registered'),
                    'can_register' => $this->isAlumni($user),
                    'show_url' => route('events.show', $event),
                ];
            });

        return Inertia::render('events/Index', [
            'events' => $events,
        ]);
    }

    /**
     * Display one published event and its attendees.
     */
    public function show(Request $request, Event $event): Response
    {
        abort_unless(
            (is_string($event->status) ? $event->status : $event->status?->value) === EventStatus::Published->value,
            404
        );

        $event->load([
            'registrations.user:id,name,role',
            'registrations.user.alumniProfile:profile_id,user_id,profile_photo_path',
            'registrations.user.employerProfile:profile_id,user_id,profile_photo_path',
            'registrations.user.studentProfile:profile_id,user_id,profile_photo_path',
        ])->loadCount('registrations');

        $user = $request->user();
        $isRegistered = $event->registrations->contains(
            fn (EventRegistration $registration): bool => $registration->user_id === $user->id
        );

        return Inertia::render('events/Show', [
            'event' => [
                'id' => $event->getKey(),
                'title' => $event->title,
                'description' => $event->description,
                'mode' => is_string($event->mode) ? $event->mode : $event->mode?->value,
                'starts_at' => $event->starts_at?->toDateTimeString(),
                'ends_at' => $event->ends_at?->toDateTimeString(),
                'capacity' => $event->capacity,
                'location' => $event->location,
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'meeting_url' => $this->visibleMeetingUrl($event, $isRegistered),
                'poster_url' => $event->poster_path ? Storage::disk('public')->url($event->poster_path) : null,
                'attendees_count' => $event->registrations_count,
                'slots_left' => $event->capacity === null ? null : max($event->capacity - $event->registrations_count, 0),
                'is_full' => $event->capacity !== null && $event->registrations_count >= $event->capacity,
                'is_registered' => $isRegistered,
                'can_register' => $this->isAlumni($user),
                'register_url' => route('events.registrations.store', $event),
                'unregister_url' => route('events.registrations.destroy', $event),
                'attendees' => $event->registrations
                    ->map(function (EventRegistration $registration): array {
                        $profilePhotoPath = $registration->user?->studentProfile?->profile_photo_path
                            ?? $registration->user?->alumniProfile?->profile_photo_path
                            ?? $registration->user?->employerProfile?->profile_photo_path;

                        return [
                            'id' => $registration->user_id,
                            'name' => $registration->user?->name,
                            'role' => $registration->user?->role instanceof UserRole
                                ? $registration->user->role->value
                                : $registration->user?->role,
                            'profile_photo_url' => $profilePhotoPath
                                ? Storage::disk('public')->url($profilePhotoPath)
                                : null,
                        ];
                    })
                    ->values()
                    ->all(),
            ],
        ]);
    }

    /**
     * Register authenticated student/alumni user to an event.
     */
    public function register(Request $request, Event $event): RedirectResponse
    {
        abort_unless($this->isAlumni($request->user()), 403);

        DB::transaction(function () use ($request, $event): void {
            $freshEvent = Event::query()
                ->whereKey($event->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ((is_string($freshEvent->status) ? $freshEvent->status : $freshEvent->status?->value) !== EventStatus::Published->value) {
                throw ValidationException::withMessages([
                    'event' => 'This event is not open for registration.',
                ]);
            }

            $alreadyRegistered = EventRegistration::query()
                ->where('event_id', $freshEvent->getKey())
                ->where('user_id', $request->user()->id)
                ->exists();

            if ($alreadyRegistered) {
                throw ValidationException::withMessages([
                    'event' => 'You are already registered for this event.',
                ]);
            }

            if ($freshEvent->capacity !== null && $freshEvent->registrations()->count() >= $freshEvent->capacity) {
                throw ValidationException::withMessages([
                    'event' => 'This event is full.',
                ]);
            }

            EventRegistration::query()->create([
                'event_id' => $freshEvent->getKey(),
                'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('status', 'You have successfully joined the event.');
    }

    /**
     * Remove authenticated student/alumni user registration.
     */
    public function unregister(Request $request, Event $event): RedirectResponse
    {
        abort_unless($this->isAlumni($request->user()), 403);

        EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->where('user_id', $request->user()->id)
            ->delete();

        return back()->with('status', 'You have left the event.');
    }

    /**
     * Determine whether the authenticated user is alumni.
     */
    private function isAlumni(object $user): bool
    {
        return ($user->role instanceof UserRole ? $user->role->value : $user->role) === UserRole::Alumni->value;
    }

    private function visibleMeetingUrl(Event $event, bool $isRegistered): ?string
    {
        $mode = is_string($event->mode) ? $event->mode : $event->mode?->value;

        if ($mode !== 'online') {
            return null;
        }

        return $isRegistered ? $event->meeting_url : null;
    }
}
