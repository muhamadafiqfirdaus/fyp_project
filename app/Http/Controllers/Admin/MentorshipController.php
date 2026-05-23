<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class MentorshipController extends Controller
{
    /**
     * Display a read-only admin overview of mentorship activity.
     */
    public function __invoke(): Response
    {
        $statuses = ['pending', 'accepted', 'rejected', 'completion_pending', 'completed'];
        $statusCounts = array_fill_keys($statuses, 0);

        MentorshipRequest::query()
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->each(function (int $count, string $status) use (&$statusCounts): void {
                $statusCounts[$status] = $count;
            });

        return Inertia::render('admin/Mentorship', [
            'summary' => [
                'total' => MentorshipRequest::query()->count(),
                'messages' => MentorshipMessage::query()->count(),
                'by_status' => $statusCounts,
            ],
            'requests' => MentorshipRequest::query()
                ->with([
                    'student:id,name,email',
                    'student.studentProfile:profile_id,user_id,profile_photo_path',
                    'alumni:id,name,email',
                    'alumni.alumniProfile:profile_id,user_id,profile_photo_path',
                ])
                ->latest()
                ->limit(30)
                ->get()
                ->map(fn (MentorshipRequest $request): array => [
                    'id' => $request->getKey(),
                    'title' => $request->title,
                    'message' => $request->request_message,
                    'status' => $request->status,
                    'student' => [
                        'name' => $request->student?->name,
                        'email' => $request->student?->email,
                        'avatar' => $request->student !== null
                            ? $this->avatarUrl($request->student)
                            : null,
                    ],
                    'alumni' => [
                        'name' => $request->alumni?->name,
                        'email' => $request->alumni?->email,
                        'avatar' => $request->alumni !== null
                            ? $this->avatarUrl($request->alumni)
                            : null,
                    ],
                    'created_at' => $request->created_at?->toDateTimeString(),
                    'responded_at' => $request->responded_at?->toDateTimeString(),
                    'messages_count' => $request->messages()->count(),
                ]),
        ]);
    }

    private function avatarUrl(User $user): ?string
    {
        $profilePhotoPath = $user->studentProfile?->profile_photo_path
            ?? $user->alumniProfile?->profile_photo_path;

        return $profilePhotoPath
            ? Storage::disk('public')->url($profilePhotoPath)
            : null;
    }
}
