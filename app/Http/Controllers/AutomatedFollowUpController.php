<?php

namespace App\Http\Controllers;

use App\Services\AutomatedFollowUpService;
use App\Models\FollowUp;
use Illuminate\Support\Facades\Log;

class AutomatedFollowUpController extends Controller
{
    protected AutomatedFollowUpService $followUpService;

    public function __construct(AutomatedFollowUpService $followUpService)
    {
        $this->followUpService = $followUpService;
    }

    /**
     * Show the automated follow-up dashboard
     */
    public function dashboard()
    {
        try {
            $stats = $this->followUpService->getFollowUpStats();

            // Get recent follow-ups for clients where ai_followup is enabled
            $recentFollowUps = FollowUp::with(['client', 'conversation'])
                ->whereHas('client', function($query) {
                    $query->where('ai_followup', true);
                })
                ->pending()
                ->orderBy('follow_up_time')
                ->limit(10)
                ->get();

            return view('admin.automated-followups.dashboard', compact(
                'stats',
                'recentFollowUps'
            ));

        } catch (\Exception $e) {
            Log::error('Error loading follow-up dashboard: ' . $e->getMessage());
            return back()->with('error', 'Failed to load dashboard: ' . $e->getMessage());
        }
    }


}
