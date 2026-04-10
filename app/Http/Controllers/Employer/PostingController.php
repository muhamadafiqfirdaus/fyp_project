<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Posting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostingController extends Controller
{
    /**
     * Display postings for students and alumni.
     */
    public function browse(Request $request): Response
    {
        $postings = Posting::query()
            ->with('user:id,company_name')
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
                'created_at' => $posting->created_at?->toDateTimeString(),
            ]);

        return Inertia::render('postings/Index', [
            'postings' => $postings,
        ]);
    }

    /**
     * Display employer postings page.
     */
    public function index(Request $request): Response
    {
        $postings = Posting::query()
            ->where('user_id', $request->user()->id)
            ->latest('created_at')
            ->get()
            ->map(fn (Posting $posting): array => [
                'id' => $posting->id,
                'type' => $posting->type,
                'title' => $posting->title,
                'description' => $posting->description,
                'location' => $posting->location,
                'application_url' => $posting->application_url,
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
        $validated = $this->validatePosting($request);

        Posting::query()->create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return back()->with('status', 'Posting created successfully.');
    }

    /**
     * Update an existing posting.
     */
    public function update(Request $request, Posting $posting): RedirectResponse
    {
        abort_unless($posting->user_id === $request->user()->id, 403);

        $validated = $this->validatePosting($request);
        $posting->update($validated);

        return back()->with('status', 'Posting updated successfully.');
    }

    /**
     * Delete a posting.
     */
    public function destroy(Request $request, Posting $posting): RedirectResponse
    {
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
}
