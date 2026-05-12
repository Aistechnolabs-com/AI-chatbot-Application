<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\TestMail;
use Exception;

class MailController extends Controller
{
    /**
     * Show the email test form
     */
    public function index()
    {
        return view('emails.test-form');
    }

    /**
     * Send a test email
     */
    public function sendTestEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'message' => 'nullable|string|max:500',
        ]);

        try {
            $data = [
                'message' => $request->message ?? 'This is a test email from AIS CRM System.',
                'sent_at' => now()->format('F j, Y g:i A'),
            ];

            Mail::to($request->email)->send(new TestMail($data));

            return back()->with('success', 'Test email sent successfully to ' . $request->email . '! Please check your inbox.');
        } catch (Exception $e) {
            return back()->with('error', 'Failed to send email: ' . $e->getMessage());
        }
    }

    /**
     * Check email configuration
     */
    public function checkConfiguration()
    {
        $config = [
            'mailer' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'encryption' => config('mail.mailers.smtp.encryption'),
            'username' => config('mail.mailers.smtp.username'),
            'from_address' => config('mail.from.address'),
            'from_name' => config('mail.from.name'),
        ];

        return response()->json([
            'status' => 'success',
            'configuration' => $config,
        ]);
    }
}
