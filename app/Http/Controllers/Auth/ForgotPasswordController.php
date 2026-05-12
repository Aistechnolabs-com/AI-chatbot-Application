<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\User;
use App\Mail\PasswordResetMail;
use App\Mail\PasswordChangedConfirmationMail;
use Carbon\Carbon;

class ForgotPasswordController extends Controller
{
    /**
     * Show the forgot password form
     */
    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle forgot password request - send reset link
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        // Find user by email
        $user = User::where('email', $request->email)->first();

        // Check if user exists
        if (!$user) {
            return back()->withErrors([
                'email' => 'We could not find a user with that email address.',
            ])->withInput();
        }

        // Check if user is active
        if (!$user->isActive()) {
            return back()->withErrors([
                'email' => 'Your account has been deactivated. Please contact administrator.',
            ])->withInput();
        }

        // Check if user has Admin or Agent role only
        if (!$user->isAdmin() && !$user->isAgent()) {
            return back()->withErrors([
                'email' => 'Password reset is only available for Admin and Agent users.',
            ])->withInput();
        }

        // Delete any existing tokens for this email
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        // Create a new token
        $token = Str::random(64);

        // Store the token in database
        DB::table('password_reset_tokens')->insert([
            'email' => $request->email,
            'token' => Hash::make($token),
            'created_at' => Carbon::now(),
        ]);

        // Generate reset URL
        $resetUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $request->email,
        ], false));

        try {
            // Send email with reset link
            Mail::to($request->email)->send(new PasswordResetMail($user, $resetUrl, $token));

            return back()->with('success', 'We have emailed your password reset link! Please check your email.');
        } catch (\Exception $e) {
            return back()->withErrors([
                'email' => 'Failed to send reset email. Please try again later or contact support.',
            ]);
        }
    }

    /**
     * Show the reset password form
     */
    public function showResetPasswordForm(Request $request, $token = null)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    /**
     * Handle password reset request
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]{8,}$/',
            ],
        ], [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ]);

        // Find user by email
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'We could not find a user with that email address.',
            ])->withInput($request->only('email'));
        }

        // Check if user has Admin or Agent role only
        if (!$user->isAdmin() && !$user->isAgent()) {
            return back()->withErrors([
                'email' => 'Password reset is only available for Admin and Agent users.',
            ])->withInput($request->only('email'));
        }

        // Verify token
        $tokenData = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$tokenData) {
            return back()->withErrors([
                'token' => 'This password reset token is invalid.',
            ])->withInput($request->only('email'));
        }

        // Check if token is expired (24 hours)
        $createdAt = Carbon::parse($tokenData->created_at);
        if (Carbon::now()->diffInHours($createdAt) > 24) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return back()->withErrors([
                'token' => 'This password reset token has expired. Please request a new one.',
            ])->withInput($request->only('email'));
        }

        // Verify token hash
        if (!Hash::check($request->token, $tokenData->token)) {
            return back()->withErrors([
                'token' => 'This password reset token is invalid.',
            ])->withInput($request->only('email'));
        }

        // Update user password
        $user->password = Hash::make($request->password);
        $user->save();

        // Delete the used token
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        try {
            // Send confirmation email
            Mail::to($user->email)->send(new PasswordChangedConfirmationMail($user));
            \Log::info('Password changed confirmation email sent to: ' . $user->email);
        } catch (\Exception $e) {
            // Log the error but continue
            \Log::error('Failed to send password changed confirmation email: ' . $e->getMessage());
        }

        // Redirect to login with success message
        return redirect()->route('login')->with('success', 'Your password has been reset successfully! You can now login with your new password.');
    }
}
