<?php

namespace App\Http\Controllers;

use App\Models\FollowUpTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class FollowUpTimeController extends Controller
{
    /**
     * Display a listing of follow-up times.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = FollowUpTime::ordered();

        // Apply filters
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('key', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $followUpTimes = $query->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $followUpTimes,
                'total' => $followUpTimes->count(),
            ]);
        }

        return view('admin.follow-up-times.index', compact('followUpTimes'));
    }

    /**
     * Show the form for creating a new follow-up time.
     */
    public function create(): View
    {
        $maxOrder = FollowUpTime::max('order') ?? 0;
        $nextOrder = $maxOrder + 1;

        return view('admin.follow-up-times.create', compact('nextOrder'));
    }

    /**
     * Store a newly created follow-up time.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'key' => 'required|string|max:100|unique:follow_up_times,key|regex:/^[a-z0-9_-]+$/',
            'hours' => 'required|integer|min:0|max:8760',
            'minutes' => 'required|integer|min:0|max:59',
            'order' => 'required|integer|min:1|unique:follow_up_times,order',
            'is_active' => 'sometimes|boolean',
            'description' => 'nullable|string|max:1000',
        ], [
            'key.regex' => 'Key must be lowercase letters, numbers, hyphens, or underscores only. No spaces or uppercase letters allowed.',
        ]);

        // Validate that at least one time component is greater than 0
        if ($validated['hours'] == 0 && $validated['minutes'] == 0) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'At least one time component (hours or minutes) must be greater than 0.',
                ], 422);
            }

            return back()->withErrors([
                'minutes' => 'At least one time component (hours or minutes) must be greater than 0.'
            ])->withInput();
        }

        // Handle is_active checkbox (defaults to false if not checked)
        $validated['is_active'] = $request->has('is_active') ? true : false;

        $followUpTime = FollowUpTime::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Follow-up time created successfully',
                'data' => $followUpTime,
            ], 201);
        }

        return redirect()->route('crm.follow-up-times.index')
            ->with('success', 'Follow-up time created successfully');
    }

    /**
     * Display the specified follow-up time.
     */
    public function show(FollowUpTime $followUpTime): View|JsonResponse
    {
        $followUpTime->load('followUps');

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $followUpTime,
            ]);
        }

        return view('admin.follow-up-times.show', compact('followUpTime'));
    }

    /**
     * Show the form for editing the specified follow-up time.
     */
    public function edit(FollowUpTime $followUpTime): View
    {
        return view('admin.follow-up-times.edit', compact('followUpTime'));
    }

    /**
     * Update the specified follow-up time.
     */
    public function update(Request $request, FollowUpTime $followUpTime): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'key' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('follow_up_times', 'key')->ignore($followUpTime->id),
            ],
            'hours' => 'required|integer|min:0|max:8760',
            'minutes' => 'required|integer|min:0|max:59',
            'order' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('follow_up_times', 'order')->ignore($followUpTime->id),
            ],
            'is_active' => 'sometimes|boolean',
            'description' => 'nullable|string|max:1000',
        ], [
            'key.regex' => 'Key must be lowercase letters, numbers, hyphens, or underscores only. No spaces or uppercase letters allowed.',
        ]);

        // Validate that at least one time component is greater than 0
        if ($validated['hours'] == 0 && $validated['minutes'] == 0) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'At least one time component (hours or minutes) must be greater than 0.',
                ], 422);
            }

            return back()->withErrors([
                'minutes' => 'At least one time component (hours or minutes) must be greater than 0.'
            ])->withInput();
        }

        // Handle is_active checkbox (defaults to false if not checked)
        $validated['is_active'] = $request->has('is_active') ? true : false;

        $followUpTime->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Follow-up time updated successfully',
                'data' => $followUpTime->fresh(),
            ]);
        }

        return redirect()->route('crm.follow-up-times.index')
            ->with('success', 'Follow-up time updated successfully');
    }

    /**
     * Remove the specified follow-up time.
     */
    public function destroy(FollowUpTime $followUpTime): RedirectResponse|JsonResponse
    {
        // Check if this follow-up time is being used
        $followUpsCount = $followUpTime->followUps()->count();

        if ($followUpsCount > 0) {
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot delete this follow-up time as it is being used by {$followUpsCount} follow-up(s).",
                ], 422);
            }

            return back()->withErrors([
                'delete' => "Cannot delete this follow-up time as it is being used by {$followUpsCount} follow-up(s)."
            ]);
        }

        $followUpTime->delete();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Follow-up time deleted successfully',
            ]);
        }

        return redirect()->route('crm.follow-up-times.index')
            ->with('success', 'Follow-up time deleted successfully');
    }

    /**
     * Get follow-up times sequence for API.
     */
    public function sequence(): JsonResponse
    {
        $sequence = FollowUpTime::getActiveSequence();

        return response()->json([
            'success' => true,
            'data' => $sequence,
            'total' => $sequence->count(),
        ]);
    }

    /**
     * Get follow-up time options for dropdowns.
     */
    public function options(): JsonResponse
    {
        $options = FollowUpTime::getOptionsArray();

        return response()->json([
            'success' => true,
            'data' => $options,
        ]);
    }

    /**
     * Toggle active status of follow-up time.
     */
    public function toggleActive(FollowUpTime $followUpTime): JsonResponse
    {
        $followUpTime->update(['is_active' => !$followUpTime->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Follow-up time status updated successfully',
            'data' => $followUpTime->fresh(),
        ]);
    }

    /**
     * Bulk update follow-up times order.
     */
    public function bulkUpdateOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:follow_up_times,id',
            'items.*.order' => 'required|integer|min:1',
        ]);

        foreach ($validated['items'] as $item) {
            FollowUpTime::where('id', $item['id'])
                ->update(['order' => $item['order']]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Follow-up times order updated successfully',
        ]);
    }

    /**
     * Get statistics for follow-up times.
     */
    public function stats(): JsonResponse
    {
        $stats = [
            'total' => FollowUpTime::count(),
            'active' => FollowUpTime::active()->count(),
            'inactive' => FollowUpTime::where('is_active', false)->count(),
            'shortest_duration' => FollowUpTime::active()->min('total_minutes'),
            'longest_duration' => FollowUpTime::active()->max('total_minutes'),
            'average_duration' => FollowUpTime::active()->avg('total_minutes'),
        ];

        // Format durations
        if ($stats['shortest_duration']) {
            $shortest = FollowUpTime::active()->orderBy('total_minutes')->first();
            $stats['shortest_duration_formatted'] = $shortest->formatted_duration;
        }

        if ($stats['longest_duration']) {
            $longest = FollowUpTime::active()->orderBy('total_minutes', 'desc')->first();
            $stats['longest_duration_formatted'] = $longest->formatted_duration;
        }

        if ($stats['average_duration']) {
            $avgMinutes = round($stats['average_duration']);
            $avgHours = intval($avgMinutes / 60);
            $avgMins = $avgMinutes % 60;
            $stats['average_duration_formatted'] = $avgHours > 0
                ? "{$avgHours}h {$avgMins}m"
                : "{$avgMins}m";
        }

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }
}
