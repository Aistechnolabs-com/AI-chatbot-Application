<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FollowUpHistory;
use App\Models\Client;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class FollowUpHistoryController extends Controller
{
        /**
     * Display the follow-up history index page
     */
    public function index(Request $request)
    {
        $stats = $this->getStats();

        $query = FollowUpHistory::with(['client.countryCode', 'conversation', 'followUpTime']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('follow_up_order')) {
            $query->where('follow_up_order', $request->follow_up_order);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sent_time', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sent_time', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('client', function($clientQuery) use ($search) {
                    $clientQuery->where('name', 'like', "%{$search}%")
                               ->orWhere('email', 'like', "%{$search}%")
                               ->orWhere('phone', 'like', "%{$search}%");
                })
                ->orWhere('message_sent', 'like', "%{$search}%");
            });
        }

        $histories = $query->latest('sent_time')->paginate(20)->withQueryString();

        return view('admin.follow-up-history.index', compact('stats', 'histories'));
    }

    /**
     * Get data for DataTables
     */
    public function getData(Request $request)
    {
        $query = FollowUpHistory::with(['client.countryCode', 'conversation', 'followUpTime'])
            ->select('follow_up_histories.*');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('order')) {
            $query->where('follow_up_order', $request->order);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sent_time', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sent_time', '<=', $request->date_to);
        }

        return DataTables::of($query)
            ->addColumn('client', function (FollowUpHistory $history) {
                return [
                    'name' => $history->client->name ?? 'Unknown',
                    'email' => $history->client->email ?? '',
                    'phone' => $history->client->phone ?? ''
                ];
            })
            ->addColumn('scheduled_time_formatted', function (FollowUpHistory $history) {
                return $history->scheduled_time_ist ?
                    $history->scheduled_time_ist->format('M j, Y g:i A') :
                    'N/A';
            })
            ->addColumn('sent_time_formatted', function (FollowUpHistory $history) {
                return $history->sent_time_ist ?
                    $history->sent_time_ist->format('M j, Y g:i A') :
                    'N/A';
            })
            ->editColumn('message_sent', function (FollowUpHistory $history) {
                return $history->message_sent ?: '';
            })
            ->filterColumn('client.name', function ($query, $keyword) {
                $query->whereHas('client', function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('email', 'like', "%{$keyword}%")
                      ->orWhere('phone', 'like', "%{$keyword}%");
                });
            })
            ->make(true);
    }

    /**
     * Show specific follow-up history details
     */
    public function show(FollowUpHistory $followUpHistory)
    {
        $followUpHistory->load(['client.countryCode', 'conversation', 'followUpTime']);

        return response()->json([
            'id' => $followUpHistory->id,
            'client' => [
                'name' => $followUpHistory->client->name ?? 'Unknown',
                'email' => $followUpHistory->client->email ?? '',
                'phone' => $followUpHistory->client->formatted_phone ?? $followUpHistory->client->phone ?? ''
            ],
            'follow_up_order' => $followUpHistory->follow_up_order,
            'order_sequence' => $followUpHistory->order_sequence,
            'message_sent' => $followUpHistory->message_sent,
            'error_message' => $followUpHistory->error_message,
            'status' => $followUpHistory->status,
            'scheduled_time_formatted' => $followUpHistory->scheduled_time_ist ?
                $followUpHistory->scheduled_time_ist->format('M j, Y g:i A') :
                'N/A',
            'sent_time_formatted' => $followUpHistory->sent_time_ist ?
                $followUpHistory->sent_time_ist->format('M j, Y g:i A') :
                'N/A',
            'channel_type' => $followUpHistory->channel_type,
            'metadata' => $followUpHistory->metadata,
            'duration_minutes' => $followUpHistory->duration_minutes
        ]);
    }

        /**
     * Get statistics for the dashboard
     */
    public function getStats()
    {
        $totalSent = FollowUpHistory::count();
        $completed = FollowUpHistory::where('status', 'completed')->count();
        $failed = FollowUpHistory::where('status', 'failed')->count();
        $cancelled = FollowUpHistory::where('status', 'cancelled')->count();

        $successRate = $totalSent > 0 ? round(($completed / $totalSent) * 100, 1) . '%' : '0%';

        return [
            'total_sent' => $totalSent,
            'completed' => $completed,
            'failed' => $failed,
            'cancelled' => $cancelled,
            'success_rate' => $successRate
        ];
    }

    /**
     * Get statistics for AJAX updates
     */
    public function statsData()
    {
        return response()->json($this->getStats());
    }

    /**
     * Get follow-up history for a specific client
     */
    public function getClientHistory(Client $client)
    {
        $histories = FollowUpHistory::forClient($client->id)
            ->with(['conversation', 'followUpTime', 'client.countryCode'])
            ->latest('sent_time')
            ->get();

        $stats = FollowUpHistory::getStatsForClient($client->id);

        return response()->json([
            'histories' => $histories,
            'stats' => $stats
        ]);
    }

    /**
     * Get recent activity
     */
    public function getRecentActivity(Request $request)
    {
        $limit = $request->get('limit', 10);

        $recentActivity = FollowUpHistory::getRecentActivity($limit);

        return response()->json($recentActivity);
    }

    /**
     * Export follow-up history to CSV
     */
    public function export(Request $request)
    {
        $query = FollowUpHistory::with(['client', 'conversation', 'followUpTime']);

        // Apply same filters as DataTables
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('order')) {
            $query->where('follow_up_order', $request->order);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('sent_time', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('sent_time', '<=', $request->date_to);
        }

        $histories = $query->latest('sent_time')->get();

        $filename = 'follow-up-history-' . now()->format('Y-m-d-H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($histories) {
            $file = fopen('php://output', 'w');

            // CSV headers
            fputcsv($file, [
                'ID', 'Client Name', 'Client Email', 'Client Phone',
                'Follow-up Order', 'Status', 'Scheduled Time', 'Sent Time',
                'Channel Type', 'Message Content', 'Error Message'
            ]);

            // CSV data
            foreach ($histories as $history) {
                fputcsv($file, [
                    $history->id,
                    $history->client->name ?? 'Unknown',
                    $history->client->email ?? '',
                    $history->client->phone ?? '',
                    $history->follow_up_order,
                    $history->status,
                    $history->scheduled_time_ist ? $history->scheduled_time_ist->format('Y-m-d H:i:s') : '',
                    $history->sent_time_ist ? $history->sent_time_ist->format('Y-m-d H:i:s') : '',
                    $history->channel_type ?? '',
                    $history->message_sent ?? '',
                    $history->error_message ?? ''
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
