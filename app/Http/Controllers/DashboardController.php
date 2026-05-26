<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\AlumniDashboardService;
use App\Services\AlumniEngagementService;
use App\Services\EmployerDashboardService;
use App\Services\StudentDashboardService;
use Illuminate\Http\RedirectResponse;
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
        AlumniDashboardService $alumniDashboardService,
        StudentDashboardService $studentDashboardService,
        EmployerDashboardService $employerDashboardService
    ): Response|RedirectResponse {
        $user = $request->user();
        $isAdmin = $user->roleValue() === UserRole::Admin->value;
        $isAlumni = $user->roleValue() === UserRole::Alumni->value;
        $isStudent = $user->roleValue() === UserRole::Student->value;
        $isEmployer = $user->roleValue() === UserRole::Employer->value;

        if ($isAdmin) {
            return redirect()->route('admin.dashboard');
        }

        return Inertia::render('Dashboard', [
            'engagement' => $isAlumni
                ? $engagementService->dashboardSummary($user)
                : null,
            'alumniDashboard' => $isAlumni
                ? $alumniDashboardService->summary($user)
                : null,
            'studentDashboard' => $isStudent
                ? $studentDashboardService->summary($user)
                : null,
            'employerDashboard' => $isEmployer
                ? $employerDashboardService->summary($user)
                : null,
        ]);
    }
}
