<?php

namespace App\Http\Controllers\Alumni;

use App\Http\Controllers\Controller;
use App\Services\AlumniEngagementService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EngagementController extends Controller
{
    /**
     * Display the alumni engagement and gamification page.
     */
    public function __invoke(Request $request, AlumniEngagementService $engagementService): Response
    {
        return Inertia::render('alumni/Engagement', [
            'engagement' => $engagementService->engagementSummary($request->user()),
        ]);
    }
}
