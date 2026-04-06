<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserApprovalController extends Controller
{
    /**
     * Display users requiring moderation.
     */
    public function index(): Response
    {
        $users = User::query()
            ->where('role', '!=', UserRole::Admin->value)
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('created_at')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => is_string($user->role) ? $user->role : $user->role->value,
                'status' => is_string($user->status) ? $user->status : $user->status->value,
                'created_at' => $user->created_at?->toDateTimeString(),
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
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_column(UserStatus::cases(), 'value'))],
        ]);

        if ($request->user()->is($user)) {
            return back()->withErrors([
                'status' => 'You cannot change your own account status.',
            ]);
        }

        $user->update([
            'status' => $validated['status'],
        ]);

        return back()->with('status', 'User status updated.');
    }
}
