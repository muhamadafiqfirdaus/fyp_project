<?php

// C:\Users\acer\Herd\fyp_project\app\Http\Middleware\CheckUserStatus.php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$allowedStatuses): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $statuses = $allowedStatuses === [] ? [UserStatus::Active->value] : $allowedStatuses;
        $userStatus = is_string($user->status) ? $user->status : $user->status->value;

        if (! in_array($userStatus, $statuses, true)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account is pending approval or has been suspended.',
            ]);
        }

        return $next($request);
    }
}
