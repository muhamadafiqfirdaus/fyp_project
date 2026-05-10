<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserApprovalController extends Controller
{
    /**
     * Display users requiring moderation.
     */
    public function index(): Response
    {
        $users = User::query()
            ->where('role', '!=', UserRole::Admin->value)
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [UserStatus::Pending->value])
            ->latest('created_at')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->roleValue(),
                'status' => $user->statusValue(),
                'created_at' => $user->created_at?->toDateTimeString(),
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'graduation_year' => $user->graduation_year,
                'national_id' => $user->national_id,
                'passport_number' => $user->passport_number,
                'company_name' => $user->company_name,
                'support_document_path' => $user->support_document_path,
                'support_document_url' => $user->support_document_path
                    ? route('admin.user-approvals.document', $user)
                    : null,
                'update_url' => route('admin.user-approvals.update', $user),
            ]);

        return Inertia::render('admin/UserApprovals', [
            'users' => $users,
        ]);
    }

    /**
     * Update a user's approval status.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_column(UserStatus::cases(), 'value'))],
        ]);

        if ($admin->is($user)) {
            return back()->withErrors([
                'status' => 'You cannot change your own account status.',
            ]);
        }

        $user->fill([
            'status' => $validated['status'],
        ])->save();

        return back()->with('status', 'User status updated.');
    }

    /**
     * Download a user's support document.
     */
    public function document(User $user): StreamedResponse
    {
        $supportDocumentPath = $user->support_document_path;

        abort_unless(is_string($supportDocumentPath) && $supportDocumentPath !== '', 404);
        abort_unless(Storage::disk('local')->exists($supportDocumentPath), 404);

        return Storage::disk('local')->download($supportDocumentPath);
    }
}
