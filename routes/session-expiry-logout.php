<?php

/**
 * Session Expiry Logout Route
 * This route handles logout specifically for session expiry scenarios
 */

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

// Logout route specifically for session expiry
Route::post('/session-expired-logout', function () {
    $userId = null;

    // Get user ID before logging out (for broadcasting to other tabs)
    if (Auth::check()) {
        $userId = Auth::id();

        // Broadcast session expiry to ALL other tabs for this user
        session_expired($userId);
    }

    // Logout the user
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    // Redirect to login with session expired message
    return redirect()->route('login')->with('session_expired', true);
})->name('session.expired.logout');

// GET version for direct access (e.g., from JavaScript redirect or AJAX)
Route::get('/session-expired-logout', function () {
    $userId = null;

    // Get user ID before logging out (for broadcasting to other tabs)
    if (Auth::check()) {
        $userId = Auth::id();

        // Broadcast session expiry to ALL other tabs for this user
        // This ensures all open tabs show the modal
        session_expired($userId);

        // Now logout the user
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
    }

    // If AJAX request, return JSON
    if (request()->wantsJson() || request()->ajax()) {
        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully',
            'redirect' => route('login')
        ]);
    }

    // Otherwise redirect to login with session expired message
    return redirect()->route('login')->with('session_expired', true)->with('info', 'Your session has expired. Please login again.');
})->name('session.expired.logout.get');

