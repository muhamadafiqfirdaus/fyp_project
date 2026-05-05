<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\AlumniDashboardService;
use App\Services\AlumniEngagementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the authenticated dashboard.
     */
    public function __invoke(
        Request $request,
        AlumniEngagementService $engagementService,
        AlumniDashboardService $alumniDashboardService
    ): Response {
        $user = $request->user();
        $isAlumni = $user->roleValue() === UserRole::Alumni->value;

        return Inertia::render('Dashboard', [
            'engagement' => $isAlumni
                ? $engagementService->dashboardSummary($user)
                : null,
            'alumniDashboard' => $isAlumni
                ? $alumniDashboardService->summary($user)
                : null,
        ]);
    }
}
