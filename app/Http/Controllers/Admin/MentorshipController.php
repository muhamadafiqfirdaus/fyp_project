<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        $totalRequests = MentorshipRequest::query()->count();
        $messageCount = MentorshipMessage::query()->count();

        MentorshipRequest::query()
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->each(function (int $count, string $status) use (&$statusCounts): void {
                $statusCounts[$status] = $count;
            });

        $requests = MentorshipRequest::query()
            ->with([
                'student:id,name,email',
                'student.studentProfile:profile_id,user_id,profile_photo_path',
                'alumni:id,name,email',
                'alumni.alumniProfile:profile_id,user_id,profile_photo_path',
            ])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $requests->setCollection($requests->getCollection()->map(fn (MentorshipRequest $request): array => [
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
        ]));

        return Inertia::render('admin/Mentorship', [
            'summary' => [
                'total' => $totalRequests,
                'messages' => $messageCount,
                'by_status' => $statusCounts,
            ],
            'analytics' => [
                'active_mentorships' => $statusCounts['accepted'] + $statusCounts['completion_pending'],
                'completion_rate' => $totalRequests > 0
                    ? (int) round(($statusCounts['completed'] / $totalRequests) * 100)
                    : 0,
                'average_response_hours' => $this->averageResponseHours(),
                'stale_pending' => MentorshipRequest::query()
                    ->where('status', 'pending')
                    ->where('created_at', '<=', now()->subDays(7))
                    ->count(),
                'monthly_requests' => $this->monthlyRequestTrend(),
                'top_mentors' => $this->topMentors(),
            ],
            'requests' => [
                'data' => $requests->items(),
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
                'from' => $requests->firstItem(),
                'to' => $requests->lastItem(),
                'prev_page_url' => $requests->previousPageUrl(),
                'next_page_url' => $requests->nextPageUrl(),
            ],
        ]);
    }

    private function averageResponseHours(): ?float
    {
        $respondedRequests = MentorshipRequest::query()
            ->whereNotNull('responded_at')
            ->whereNotNull('created_at')
            ->get(['created_at', 'responded_at']);

        if ($respondedRequests->isEmpty()) {
            return null;
        }

        $averageSeconds = $respondedRequests
            ->map(fn (MentorshipRequest $request): int => max(
                $request->created_at->diffInSeconds($request->responded_at, false),
                0
            ))
            ->average();

        return round($averageSeconds / 3600, 1);
    }

    /**
     * @return array<int, array{label:string,total:int,completed:int,pending:int}>
     */
    private function monthlyRequestTrend(int $months = 6): array
    {
        $start = now()
            ->startOfMonth()
            ->subMonths(max($months - 1, 0));

        $series = collect(range(0, $months - 1))
            ->mapWithKeys(function (int $offset) use ($start): array {
                $month = $start->copy()->addMonths($offset);

                return [
                    $month->format('Y-m') => [
                        'label' => $month->format('M Y'),
                        'total' => 0,
                        'completed' => 0,
                        'pending' => 0,
                    ],
                ];
            });

        MentorshipRequest::query()
            ->where('created_at', '>=', $start)
            ->get(['status', 'created_at'])
            ->each(function (MentorshipRequest $request) use (&$series): void {
                $key = $request->created_at?->format('Y-m');

                if ($key === null || ! $series->has($key)) {
                    return;
                }

                $month = $series->get($key);
                $month['total']++;

                if ($request->status === 'completed') {
                    $month['completed']++;
                }

                if ($request->status === 'pending') {
                    $month['pending']++;
                }

                $series->put($key, $month);
            });

        return $series->values()->all();
    }

    /**
     * @return array<int, array{id:int|null,name:string,email:string|null,active_requests:int,total_requests:int,completed_requests:int,messages_count:int}>
     */
    private function topMentors(): array
    {
        $messageCounts = $this->mentorMessageCounts();

        return MentorshipRequest::query()
            ->select('alumni_id')
            ->selectRaw('COUNT(*) as total_requests')
            ->selectRaw("SUM(CASE WHEN status IN ('accepted', 'completion_pending') THEN 1 ELSE 0 END) as active_requests")
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_requests")
            ->with('alumni:id,name,email')
            ->groupBy('alumni_id')
            ->orderByDesc(DB::raw("SUM(CASE WHEN status IN ('accepted', 'completion_pending') THEN 1 ELSE 0 END)"))
            ->orderByDesc(DB::raw('COUNT(*)'))
            ->limit(5)
            ->get()
            ->map(fn (MentorshipRequest $request): array => [
                'id' => $request->alumni?->id,
                'name' => $request->alumni?->name ?? 'Deleted alumni',
                'email' => $request->alumni?->email,
                'active_requests' => (int) $request->active_requests,
                'total_requests' => (int) $request->total_requests,
                'completed_requests' => (int) $request->completed_requests,
                'messages_count' => (int) ($messageCounts->get($request->alumni_id, 0)),
            ])
            ->all();
    }

    /**
     * @return Collection<int, int>
     */
    private function mentorMessageCounts(): Collection
    {
        $requestKey = Schema::hasColumn('mentorship_requests', 'id') ? 'id' : 'request_id';
        $messageRequestKey = Schema::hasColumn('mentorship_messages', 'mentorship_request_id')
            ? 'mentorship_request_id'
            : 'request_id';

        return MentorshipMessage::query()
            ->join(
                'mentorship_requests',
                'mentorship_messages.'.$messageRequestKey,
                '=',
                'mentorship_requests.'.$requestKey
            )
            ->select('mentorship_requests.alumni_id')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('mentorship_requests.alumni_id')
            ->pluck('aggregate', 'mentorship_requests.alumni_id');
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
