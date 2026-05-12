<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriskopeAccount;
use App\Models\Channel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class PeriskopeAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $accounts = PeriskopeAccount::withCount('channels')->orderBy('created_at', 'desc')->get();
        return view('super-admin.periskope-accounts.index', compact('accounts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('super-admin.periskope-accounts.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:50',
            'api_key' => 'required|string',
            'send_url' => 'nullable|url|max:255',
            'is_active' => 'boolean',
        ]);

        $account = PeriskopeAccount::create($validated);

        // Automatically create a linked channel
        $channel = Channel::create([
            'name' => $account->name,
            'type' => 'WhatsApp - Peri',
            'description' => 'Automatically created for Periskope account: ' . $account->name,
            'is_active' => $account->is_active,
            'periskope_account_id' => $account->id,
            'created_by' => Auth::id(),
            'configuration' => [
                'periskope_account_id' => $account->id,
                'phone_number' => $account->phone_number,
            ],
        ]);

        Log::info('Periskope account and linked channel created', [
            'account_id' => $account->id,
            'channel_id' => $channel->id,
            'user_id' => Auth::id()
        ]);

        return redirect()->route('super-admin.periskope-accounts.index')
            ->with('success', 'Periskope account and linked channel created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PeriskopeAccount $periskopeAccount)
    {
        return view('super-admin.periskope-accounts.edit', ['account' => $periskopeAccount]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PeriskopeAccount $periskopeAccount)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:50',
            'api_key' => 'required|string',
            'send_url' => 'nullable|url|max:255',
            'is_active' => 'boolean',
        ]);

        $periskopeAccount->update($validated);

        Log::info('Periskope account updated', ['account_id' => $periskopeAccount->id, 'user_id' => auth()->id()]);

        return redirect()->route('super-admin.periskope-accounts.index')
            ->with('success', 'Periskope account updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PeriskopeAccount $periskopeAccount)
    {
        if ($periskopeAccount->channels()->count() > 0) {
            return redirect()->route('super-admin.periskope-accounts.index')
                ->with('error', 'Cannot delete account that is linked to channels.');
        }

        $periskopeAccount->delete();

        Log::info('Periskope account deleted', ['account_id' => $periskopeAccount->id, 'user_id' => auth()->id()]);

        return redirect()->route('super-admin.periskope-accounts.index')
            ->with('success', 'Periskope account deleted successfully.');
    }
}
