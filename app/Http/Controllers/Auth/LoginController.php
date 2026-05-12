<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Carbon\Carbon;

class LoginController extends Controller
{
    /**
     * Show the login form
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->intended('/conversations/chat');
        }

        return view('auth.login');
    }

    /**
     * Handle login request
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('username', 'password');

        // Try to find user by username or email
        $user = User::where('username', $credentials['username'])
            ->orWhere('email', $credentials['username'])
            ->first();

        if (!$user) {
            return back()->withErrors([
                'username' => 'The provided credentials do not match our records.',
            ])->withInput($request->only('username'));
        }

        // Check if user is active
        if (!$user->isActive()) {
            return back()->withErrors([
                'username' => 'Your account has been deactivated. Please contact administrator.',
            ])->withInput($request->only('username'));
        }

        if (Auth::attempt(['id' => $user->id, 'password' => $credentials['password']], $request->boolean('remember'))) {
            // Update last login time and set logged in flag
            $user->update([
                'last_login_at' => Carbon::now(),
                'is_logged_in' => true
            ]);

            $request->session()->regenerate();

            // If the intended URL is an API route, clear it so we don't redirect to a JSON response
            $intendedUrl = session()->pull('url.intended', '/conversations/chat');
            if (strpos($intendedUrl, '/api/') !== false) {
                return redirect('/conversations/chat');
            }

            // Redirect based on role
            if ($user->isAdmin()) {
                return redirect()->to($intendedUrl);
            } elseif ($user->isAgent()) {
                return redirect()->to($intendedUrl);
            } else {
                return redirect()->to($intendedUrl);
            }
        }

        return back()->withErrors([
            'password' => 'The provided credentials do not match our records.',
        ])->withInput($request->only('username'));
    }

    /**
     * Handle logout request
     */
    public function logout(Request $request)
    {

        // Get user ID before logging out
        $userId = Auth::check() ? Auth::id() : null;

        // Broadcast session expiry to OTHER tabs (not current tab)
        // This ensures all open tabs are notified, but the current tab
        // will immediately redirect without showing the modal
        if ($userId) {
            session_expired($userId);
            
            // Set logged out flag
            User::where('id', $userId)->update(['is_logged_in' => false]);
        }

        // Logout the user
        Auth::logout();

        // $request->session()->invalidate();
        // $request->session()->regenerateToken();

        return redirect('/login')->with('info', 'You have been logged out successfully.');
    }
}
