<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Client;
use App\Models\Meeting;

class CRMController extends Controller
{
    public function index()
    {
        // Get dashboard statistics - only counts needed for display
        $stats = [
            'total_clients' => Client::count(),
            'total_meetings' => Meeting::count(),
        ];

        // Get recent clients with only required fields
        // Fields needed: id (for routing), first_name & last_name (for full_name accessor), email, status
        $recentClients = Client::select('id', 'first_name', 'last_name', 'email', 'status', 'created_at')
            ->latest('created_at')
            ->limit(5)
            ->get();

        // Get recent meetings with only required fields and optimized relationship loading
        // Fields needed: id, title, client_id, start_time (for formatted_start_time accessor), status
        $recentMeetings = Meeting::select('id', 'title', 'client_id', 'start_time', 'status', 'created_at')
            ->with(['client:id,first_name,last_name']) // Only load client's id and name fields
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('crm.index', compact(
            'stats',
            'recentClients',
            'recentMeetings'
        ));
    }
}
