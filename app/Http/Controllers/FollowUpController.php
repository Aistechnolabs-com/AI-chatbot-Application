<?php

namespace App\Http\Controllers;

use App\Models\FollowUp;
use App\Models\Client;
use App\Services\FollowUpService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class FollowUpController extends Controller
{
    protected FollowUpService $followUpService;

    public function __construct(FollowUpService $followUpService)
    {
        $this->followUpService = $followUpService;
    }

    /**
     * Display a listing of follow-ups.
     */
    public function index(Request $request): View|JsonResponse
    {
        //Follow ups for clients where ai_followup is true
        $query = FollowUp::with(['client.countryCode', 'conversation'])
            ->whereHas('client', function($query) {
                $query->where('ai_followup', true);
            })->whereHas('conversation', function($query) {
                $query->where('status', '!=', 'archived');
            })
            ->orderBy('follow_up_time', 'asc');

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('inbox_id')) {
            $query->where('inbox_id', $request->inbox_id);
        }

        if ($request->filled('follow_up_order')) {
            $query->where('follow_up_order', $request->follow_up_order);
        }

        // Date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('follow_up_time', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('follow_up_time', '<=', $request->date_to);
        }

        $followUps = $query->paginate(20);

        // Get statistics for all follow-ups (not just paginated)
        $stats = $this->followUpService->getFollowUpStats();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $followUps,
                'stats' => $stats,
            ]);
        }

        return view('admin.follow-ups.index', compact('followUps', 'stats'));
    }

    /**
     * Show the form for creating a new follow-up.
     */
    public function create(): View
    {
        $clients = Client::active()->get(['id', 'first_name', 'last_name', 'email']);

        return view('admin.follow-ups.create', compact('clients'));
    }

    /**
     * Store a newly created follow-up.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'conversation_id' => 'required|exists:conversations,id',
            'inbox_id' => 'required|integer',
            'account_id' => 'nullable|integer',
            'follow_up_time' => 'required|date',
            'follow_up_order' => 'required|in:followup1,followup2,followup3,followup4,followup5,followup6,followup7,followup8',
            'channel_id' => 'required|string',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Convert IST time to UTC for storage
        $validated['follow_up_time'] = \Carbon\Carbon::parse($validated['follow_up_time'], 'Asia/Kolkata')->utc();

        $validated['client_last_message_time'] = now();
        $validated['status'] = 'pending';

        // Handle is_meeting_scheduled checkbox (defaults to false if not checked)
        $validated['is_meeting_scheduled'] = $request->has('is_meeting_scheduled') ? true : false;

        $followUp = FollowUp::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Follow-up created successfully',
                'data' => $followUp->load(['client', 'conversation']),
            ], 201);
        }

        return redirect()->route('crm.follow-ups.index')
            ->with('success', 'Follow-up created successfully');
    }

    /**
     * Display the specified follow-up.
     */
    public function show(FollowUp $followUp): View|JsonResponse
    {
        $followUp->load(['client', 'conversation']);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $followUp,
            ]);
        }

        return view('admin.follow-ups.show', compact('followUp'));
    }

    /**
     * Show the form for editing the specified follow-up.
     */
    public function edit(FollowUp $followUp): View
    {
        $clients = Client::active()->get(['id', 'first_name', 'last_name', 'email']);

        return view('admin.follow-ups.edit', compact('followUp', 'clients'));
    }

    /**
     * Update the specified follow-up.
     */
    public function update(Request $request, FollowUp $followUp)
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'follow_up_time' => 'required|date',
            'follow_up_order' => 'required|in:followup1,followup2,followup3,followup4,followup5,followup6,followup7,followup8',
            'status' => 'required|in:pending,completed,paused,cancelled',
            'channel_id' => 'required|string',
            'inbox_id' => 'required|integer',
            'account_id' => 'nullable|integer',
            'is_meeting_scheduled' => 'sometimes|boolean',
            'notes' => 'nullable|string|max:1000',
        ]);

        // Convert IST time to UTC for storage
        $validated['follow_up_time'] = \Carbon\Carbon::parse($validated['follow_up_time'], 'Asia/Kolkata')->utc();

        // Handle is_meeting_scheduled checkbox (defaults to false if not checked)
        $validated['is_meeting_scheduled'] = $request->has('is_meeting_scheduled') ? true : false;

        $followUp->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Follow-up updated successfully',
                'data' => $followUp->load(['client', 'conversation']),
            ]);
        }

        return redirect()->route('crm.follow-ups.index')
            ->with('success', 'Follow-up updated successfully');
    }

    /**
     * Remove the specified follow-up.
     */
    public function destroy(FollowUp $followUp)
    {
        $followUp->delete();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Follow-up deleted successfully',
            ]);
        }

        return redirect()->route('crm.follow-ups.index')
            ->with('success', 'Follow-up deleted successfully');
    }

    /**
     * Get follow-up statistics.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->followUpService->getFollowUpStats();

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Process due follow-ups manually.
     */
    public function process(): JsonResponse
    {
        try {
            $processedCount = $this->followUpService->processDueFollowUps();

            return response()->json([
                'success' => true,
                'message' => "Successfully processed {$processedCount} follow-ups",
                'processed_count' => $processedCount,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process follow-ups: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Pause follow-up for a specific client.
     */
    public function pause(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $pausedCount = FollowUp::where('client_id', $validated['client_id'])
            ->where('status', 'pending')
            ->update([
                'status' => 'paused',
                'notes' => $validated['reason'] ?? 'Manually paused',
            ]);

        return response()->json([
            'success' => true,
            'message' => "Paused {$pausedCount} follow-ups for client",
            'paused_count' => $pausedCount,
        ]);
    }

    /**
     * Resume follow-up for a specific client.
     */
    public function resume(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
        ]);

        $resumedCount = FollowUp::where('client_id', $validated['client_id'])
            ->where('status', 'paused')
            ->update([
                'status' => 'pending',
                'client_last_message_time' => now(), // Reset timer
            ]);

        return response()->json([
            'success' => true,
            'message' => "Resumed {$resumedCount} follow-ups for client",
            'resumed_count' => $resumedCount,
        ]);
    }

    /**
     * Cancel follow-up for a specific client.
     */
    public function cancel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'reason' => 'nullable|string|max:255',
        ]);

        $cancelledCount = FollowUp::where('client_id', $validated['client_id'])
            ->whereIn('status', ['pending', 'paused'])
            ->update([
                'status' => 'cancelled',
                'notes' => $validated['reason'] ?? 'Manually cancelled',
            ]);

        return response()->json([
            'success' => true,
            'message' => "Cancelled {$cancelledCount} follow-ups for client",
            'cancelled_count' => $cancelledCount,
        ]);
    }

    /**
     * Get follow-ups for a specific client.
     */
    public function byClient(Request $request, int $clientId): JsonResponse
    {
        $client = Client::findOrFail($clientId);

        $followUps = FollowUp::where('client_id', $clientId)
            ->with('conversation')
            ->orderBy('follow_up_time', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'client' => $client,
                'follow_ups' => $followUps,
            ],
        ]);
    }

    /**
     * Get due follow-ups.
     */
    public function due(): JsonResponse
    {
        $dueFollowUps = FollowUp::due()
            ->with(['client', 'conversation'])
            ->orderBy('follow_up_time', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $dueFollowUps,
            'count' => $dueFollowUps->count(),
        ]);
    }
}
