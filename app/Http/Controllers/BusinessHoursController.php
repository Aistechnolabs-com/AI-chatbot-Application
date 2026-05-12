<?php

namespace App\Http\Controllers;

use App\Models\BusinessHours;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class BusinessHoursController extends Controller
{
    /**
     * Display a listing of business hours.
     */
    public function index(Request $request): View|JsonResponse
    {
        $query = BusinessHours::orderBy('created_at', 'desc');

        // Apply filters
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('label')) {
            $query->where('label', 'like', '%' . $request->label . '%');
        }

        $businessHours = $query->get();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $businessHours,
            ]);
        }

        return view('admin.business-hours.index', compact('businessHours'));
    }

    /**
     * Show the form for creating new business hours.
     */
    public function create(): View
    {
        return view('admin.business-hours.create');
    }

    /**
     * Store newly created business hours.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'days_of_week' => 'required|array|min:1',
            'days_of_week.*' => 'integer|between:0,6',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_active' => 'sometimes|boolean',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'label' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'account_id' => 'nullable|integer',
            'team_id' => 'nullable|integer',
            'user_id' => 'nullable|integer',
        ]);

        // Convert time format
        $validated['start_time'] = $validated['start_time'] . ':00';
        $validated['end_time'] = $validated['end_time'] . ':00';

        // Remove duplicates and sort days
        $validated['days_of_week'] = array_map('intval', $validated['days_of_week']);
        $validated['days_of_week'] = array_unique($validated['days_of_week']);
        sort($validated['days_of_week']);

        // Handle is_active checkbox (defaults to false if not checked)
        $validated['is_active'] = $request->has('is_active') ? true : false;

        $businessHours = BusinessHours::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Business hours created successfully',
            'data' => $businessHours,
        ], 201);
    }

    /**
     * Display the specified business hours.
     */
    public function show(BusinessHours $businessHours): View|JsonResponse
    {
        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'data' => $businessHours,
            ]);
        }

        return view('admin.business-hours.show', compact('businessHours'));
    }

    /**
     * Show the form for editing business hours.
     */
    public function edit(BusinessHours $businessHours): View
    {
        return view('admin.business-hours.edit', compact('businessHours'));
    }

    /**
     * Update the specified business hours.
     */
    public function update(Request $request, BusinessHours $businessHours)
    {
        $validated = $request->validate([
            'days_of_week' => 'sometimes|array|min:1',
            'days_of_week.*' => 'integer|between:0,6',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i',
            'is_active' => 'sometimes|boolean',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after_or_equal:effective_from',
            'label' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'account_id' => 'nullable|integer',
            'team_id' => 'nullable|integer',
            'user_id' => 'nullable|integer',
        ]);

        // Convert time format if provided
        if (isset($validated['start_time'])) {
            $validated['start_time'] = $validated['start_time'] . ':00';
        }
        if (isset($validated['end_time'])) {
            $validated['end_time'] = $validated['end_time'] . ':00';
        }

        // Process days_of_week if provided
        if (isset($validated['days_of_week'])) {
            $validated['days_of_week'] = array_map('intval', $validated['days_of_week']);
            $validated['days_of_week'] = array_unique($validated['days_of_week']);
            sort($validated['days_of_week']);
        }

        // Validate end_time is after start_time
        if (isset($validated['start_time']) || isset($validated['end_time'])) {
            $startTime = $validated['start_time'] ?? $businessHours->start_time;
            $endTime = $validated['end_time'] ?? $businessHours->end_time;

            if ($endTime <= $startTime) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'End time must be after start time',
                    ], 422);
                }

                return back()->withErrors([
                    'end_time' => 'End time must be after start time'
                ])->withInput();
            }
        }

        // Handle is_active checkbox (defaults to false if not checked)
        $validated['is_active'] = $request->has('is_active') ? true : false;

        $businessHours->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Business hours updated successfully',
                'data' => $businessHours->fresh(),
            ]);
        }

        return redirect()->route('crm.business-hours.index')
            ->with('success', 'Business hours updated successfully');
    }

    /**
     * Remove the specified business hours.
     */
    public function destroy(BusinessHours $businessHours)
    {
        $businessHours->delete();

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Business hours deleted successfully',
            ]);
        }

        return redirect()->route('crm.business-hours.index')
            ->with('success', 'Business hours deleted successfully');
    }

    /**
     * Get business hours for a specific inbox (backward compatibility).
     * Since inbox_id is removed, this returns all active business hours.
     */
    public function byInbox(Request $request, int $inboxId): JsonResponse
    {
        $businessHours = BusinessHours::active()
            ->currentlyEffective()
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $businessHours,
            'note' => 'Inbox-specific hours are no longer supported. Returning global business hours.',
        ]);
    }

    /**
     * Get weekly schedule (backward compatibility).
     * Returns all active business hours since inbox-specific hours are removed.
     */
    public function weeklySchedule(Request $request, int $inboxId): JsonResponse
    {
        $businessHours = BusinessHours::active()
            ->currentlyEffective()
            ->get();

        // Group by days for easier consumption
        $schedule = [];
        foreach ($businessHours as $hours) {
            $schedule[] = [
                'id' => $hours->id,
                'days' => $hours->days_of_week,
                'formatted_days' => $hours->formatted_days,
                'start_time' => $hours->formatted_start_time,
                'end_time' => $hours->formatted_end_time,
                'time_range' => $hours->time_range,
                'label' => $hours->label,
                'is_active' => $hours->is_active,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $schedule,
            'note' => 'Inbox-specific schedules are no longer supported. Returning global business hours.',
        ]);
    }

    /**
     * Check if currently within business hours.
     */
    public function checkCurrentStatus(Request $request): JsonResponse
    {
        $accountId = $request->get('account_id');
        $teamId = $request->get('team_id');
        $userId = $request->get('user_id');

        $now = now();
        $dayOfWeek = $now->dayOfWeek;

        $businessHours = BusinessHours::getForDay($dayOfWeek, $accountId, $teamId, $userId);

        $isWithinHours = false;
        $nextBusinessHoursEnd = null;
        $activeBusinessHours = null;

        if ($businessHours) {
            $isWithinHours = $businessHours->isCurrentlyWithinBusinessHours($now);
            $nextBusinessHoursEnd = $businessHours->getNextBusinessHoursEnd($now);
            $activeBusinessHours = $businessHours;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'is_within_business_hours' => $isWithinHours,
                'current_time' => $now->toDateTimeString(),
                'current_day' => $now->format('l'),
                'day_of_week' => $dayOfWeek,
                'business_hours' => $activeBusinessHours,
                'next_business_hours_end' => $nextBusinessHoursEnd?->toDateTimeString(),
            ],
        ]);
    }

    /**
     * Bulk update business hours.
     */
    public function bulkUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'updates' => 'required|array',
            'updates.*.id' => 'required|exists:business_hours,id',
            'updates.*.is_active' => 'boolean',
            'updates.*.start_time' => 'sometimes|date_format:H:i',
            'updates.*.end_time' => 'sometimes|date_format:H:i',
        ]);

        $updatedCount = 0;

        foreach ($validated['updates'] as $update) {
            $businessHours = BusinessHours::find($update['id']);

            if ($businessHours) {
                // Convert time format if provided
                if (isset($update['start_time'])) {
                    $update['start_time'] = $update['start_time'] . ':00';
                }
                if (isset($update['end_time'])) {
                    $update['end_time'] = $update['end_time'] . ':00';
                }

                unset($update['id']);
                $businessHours->update($update);
                $updatedCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "Updated {$updatedCount} business hours entries",
            'updated_count' => $updatedCount,
        ]);
    }

    /**
     * Toggle active status for business hours.
     */
    public function toggleActive(BusinessHours $businessHours): JsonResponse
    {
        $businessHours->update(['is_active' => !$businessHours->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Business hours status updated',
            'data' => $businessHours->fresh(),
        ]);
    }
}
