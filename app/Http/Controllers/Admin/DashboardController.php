<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the admin analytics dashboard.
     */
    public function __invoke(AdminDashboardService $service): Response
    {
        return Inertia::render('admin/Dashboard', $service->dashboardData());
    }
}
