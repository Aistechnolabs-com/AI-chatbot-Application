<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ChatwootConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatwootConfigController extends Controller
{
    /**
     * Display the Chatwoot configuration for the current super admin.
     */
    public function index()
    {
        // Check permission for viewing chatwoot config
        if (!auth()->user()->hasRole('super_admin') && !auth()->user()->can('view chatwoot config')) {
            abort(403, 'You do not have permission to view Chatwoot configuration.');
        }

        $config = ChatwootConfiguration::getActiveConfig();

        return view('super-admin.chatwoot-config.index', compact('config'));
    }

    /**
     * Show the form for creating a new configuration.
     */
    public function create()
    {
        // Check permission for managing chatwoot config
        if (!auth()->user()->hasRole('super_admin') && !auth()->user()->can('manage chatwoot config')) {
            abort(403, 'You do not have permission to manage Chatwoot configuration.');
        }

        // Check if configuration already exists
        $existingConfig = ChatwootConfiguration::getActiveConfig();

        if ($existingConfig) {
            return redirect()->route('super-admin.chatwoot-config.edit', $existingConfig)
                            ->with('info', 'Configuration already exists. You can edit it here.');
        }

        return view('super-admin.chatwoot-config.create');
    }

    /**
     * Store a newly created configuration.
     */
    public function store(Request $request)
    {
        // Check permission for managing chatwoot config
        if (!auth()->user()->hasRole('super_admin') && !auth()->user()->can('manage chatwoot config')) {
            abort(403, 'You do not have permission to manage Chatwoot configuration.');
        }
        $request->validate([
            'chatwoot_host' => 'required|string|max:255',
            'chatwoot_api_host' => 'required|url|max:255',
            'chatwoot_api_version' => 'nullable|string|max:10',
            'chatwoot_account_id' => 'required|string|max:50',
            'chatwoot_api_key' => 'required|string|max:255',
            'chatwoot_email' => 'required|email|max:255',
            'chatwoot_password' => 'required|string|max:255',
        ]);

        // Check if configuration already exists
        $existingConfig = ChatwootConfiguration::getActiveConfig();

        if ($existingConfig) {
            return redirect()->route('super-admin.chatwoot-config.edit', $existingConfig)
                            ->with('error', 'Configuration already exists. Please edit the existing one.');
        }

        $config = ChatwootConfiguration::create([
            'chatwoot_host' => $request->chatwoot_host,
            'chatwoot_api_host' => rtrim($request->chatwoot_api_host, '/'),
            'chatwoot_api_version' => $request->chatwoot_api_version ?: 'v1',
            'chatwoot_account_id' => $request->chatwoot_account_id,
            'chatwoot_api_key' => $request->chatwoot_api_key,
            'chatwoot_email' => $request->chatwoot_email,
            'chatwoot_password' => $request->chatwoot_password,
        ]);

        return redirect()->route('super-admin.chatwoot-config.index')
                        ->with('success', 'Chatwoot configuration created successfully.');
    }

    /**
     * Show the form for editing the configuration.
     */
    public function edit(ChatwootConfiguration $chatwootConfig)
    {
        // Check permission for managing chatwoot config
        if (!auth()->user()->hasRole('super_admin') && !auth()->user()->can('manage chatwoot config')) {
            abort(403, 'You do not have permission to manage Chatwoot configuration.');
        }

        return view('super-admin.chatwoot-config.edit', compact('chatwootConfig'));
    }

    /**
     * Update the configuration.
     */
    public function update(Request $request, ChatwootConfiguration $chatwootConfig)
    {
        // Check permission for managing chatwoot config
        if (!auth()->user()->hasRole('super_admin') && !auth()->user()->can('manage chatwoot config')) {
            abort(403, 'You do not have permission to manage Chatwoot configuration.');
        }

        $request->validate([
            'chatwoot_host' => 'required|string|max:255',
            'chatwoot_api_host' => 'required|url|max:255',
            'chatwoot_api_version' => 'nullable|string|max:10',
            'chatwoot_account_id' => 'required|string|max:50',
            'chatwoot_api_key' => 'required|string|max:255',
            'chatwoot_email' => 'required|email|max:255',
            'chatwoot_password' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $chatwootConfig->update([
            'chatwoot_host' => $request->chatwoot_host,
            'chatwoot_api_host' => rtrim($request->chatwoot_api_host, '/'),
            'chatwoot_api_version' => $request->chatwoot_api_version ?: 'v1',
            'chatwoot_account_id' => $request->chatwoot_account_id,
            'chatwoot_api_key' => $request->chatwoot_api_key,
            'chatwoot_email' => $request->chatwoot_email,
            'chatwoot_password' => $request->chatwoot_password,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('super-admin.chatwoot-config.index')
                        ->with('success', 'Chatwoot configuration updated successfully.');
    }

    /**
     * Test the Chatwoot connection.
     */
    public function test(ChatwootConfiguration $chatwootConfig)
    {
        // Check permission for managing chatwoot config
        if (!auth()->user()->hasRole('super_admin') && !auth()->user()->can('manage chatwoot config')) {
            abort(403, 'You do not have permission to manage Chatwoot configuration.');
        }

        $result = $chatwootConfig->testConnection();

        if ($result['success']) {
            return redirect()->route('super-admin.chatwoot-config.index')
                            ->with('success', 'Connection test successful! ' . $result['message']);
        } else {
            return redirect()->route('super-admin.chatwoot-config.index')
                            ->with('error', 'Connection test failed: ' . $result['message']);
        }
    }

    /**
     * Remove the configuration.
     */
    public function destroy(ChatwootConfiguration $chatwootConfig)
    {
        // Check permission for managing chatwoot config
        if (!auth()->user()->hasRole('super_admin') && !auth()->user()->can('manage chatwoot config')) {
            abort(403, 'You do not have permission to manage Chatwoot configuration.');
        }

        $chatwootConfig->delete();

        return redirect()->route('super-admin.chatwoot-config.index')
                        ->with('success', 'Chatwoot configuration deleted successfully.');
    }
}
