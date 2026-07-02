<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Display event management page for admins.
     */
    public function index(): Response
    {
        $events = Event::query()
            ->withCount('registrations')
            ->latest('starts_at')
            ->get()
            ->map(fn (Event $event): array => [
                'id' => $event->getKey(),
                'title' => $event->title,
                'description' => $event->description,
                'mode' => is_string($event->mode) ? $event->mode : $event->mode?->value,
                'starts_at' => $event->starts_at?->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at?->format('Y-m-d\TH:i'),
                'capacity' => $event->capacity,
                'location' => $event->location,
                'latitude' => $event->latitude,
                'longitude' => $event->longitude,
                'meeting_url' => $event->meeting_url,
                'status' => is_string($event->status) ? $event->status : $event->status?->value,
                'poster_url' => $event->poster_path ? asset('storage/'.ltrim($event->poster_path, '/')) : null,
                'attendees_count' => $event->registrations_count,
                'update_url' => route('admin.events.update', $event),
                'delete_url' => route('admin.events.destroy', $event),
            ]);

        return Inertia::render('admin/Events', [
            'events' => $events,
            'store_url' => route('admin.events.store'),
            'new_event_id' => session('new_event_id'),
        ]);
    }

    /**
     * Store a new event.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateEvent($request, false);

        $posterPath = $this->storePoster($validated['poster'] ?? null);

        $event = Event::query()->create([
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'mode' => $validated['mode'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'capacity' => $validated['capacity'] ?? null,
            'location' => $validated['mode'] === 'offline' ? $validated['location'] : null,
            'latitude' => $validated['mode'] === 'offline' ? ($validated['latitude'] ?? null) : null,
            'longitude' => $validated['mode'] === 'offline' ? ($validated['longitude'] ?? null) : null,
            'meeting_url' => $validated['mode'] === 'online' ? $validated['meeting_url'] : null,
            'status' => EventStatus::Published->value,
            'poster_path' => $posterPath,
        ]);

        return back()->with([
            'status' => 'Event created and published successfully.',
            'new_event_id' => $event->getKey(),
        ]);
    }

    /**
     * Update an existing event.
     */
    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $this->validateEvent($request, true);

        $event->fill([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'mode' => $validated['mode'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'capacity' => $validated['capacity'] ?? null,
            'location' => $validated['mode'] === 'offline' ? $validated['location'] : null,
            'latitude' => $validated['mode'] === 'offline' ? ($validated['latitude'] ?? null) : null,
            'longitude' => $validated['mode'] === 'offline' ? ($validated['longitude'] ?? null) : null,
            'meeting_url' => $validated['mode'] === 'online' ? $validated['meeting_url'] : null,
            'status' => $validated['status'],
        ]);

        if (($validated['poster'] ?? null) instanceof UploadedFile) {
            if ($event->poster_path !== null) {
                Storage::disk('public')->delete($event->poster_path);
            }

            $event->poster_path = $validated['poster']->store('event-posters', ['disk' => 'public']);
        }

        $event->save();

        return back()->with('status', 'Event updated successfully.');
    }

    /**
     * Delete an event.
     */
    public function destroy(Event $event): RedirectResponse
    {
        $event->registrations()->delete();

        if ($event->poster_path !== null) {
            Storage::disk('public')->delete($event->poster_path);
        }

        $event->delete();

        return back()->with('status', 'Event deleted successfully.');
    }

    /**
     * Validate event payload.
     *
     * @return array<string, mixed>
     */
    private function validateEvent(Request $request, bool $isUpdate): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'mode' => ['required', Rule::in(['online', 'offline'])],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'location' => ['nullable', 'string', 'max:255', Rule::requiredIf(fn () => $request->input('mode') === 'offline')],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'meeting_url' => ['nullable', 'url', 'max:1000', Rule::requiredIf(fn () => $request->input('mode') === 'online')],
            'status' => [
                Rule::requiredIf($isUpdate),
                Rule::in(array_column(EventStatus::cases(), 'value')),
            ],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
    }

    /**
     * Store poster file if present.
     */
    private function storePoster(mixed $poster): ?string
    {
        if (! $poster instanceof UploadedFile) {
            return null;
        }

        return $poster->store('event-posters', ['disk' => 'public']);
    }
}
