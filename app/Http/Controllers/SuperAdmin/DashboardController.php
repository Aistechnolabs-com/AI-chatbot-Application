<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Display an optimized Super Admin dashboard.
     */
    public function __invoke(Request $request)
    {
        // Cache expensive aggregates briefly to cut duplicate queries while keeping data fresh
        $metrics = Cache::remember('super_admin.dashboard.metrics', now()->addMinutes(5), function () {
            $roleCounts = DB::table('model_has_roles')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->whereIn('roles.name', ['admin', 'agent'])
                ->select('roles.name', DB::raw('COUNT(*) as total'))
                ->groupBy('roles.name')
                ->pluck('total', 'name');

            return [
                'adminCount' => (int) ($roleCounts['admin'] ?? 0),
                'agentCount' => (int) ($roleCounts['agent'] ?? 0),
                'channelCount' => Channel::count(),
            ];
        });

        $recentAdmins = Cache::remember('super_admin.dashboard.recent_admins', now()->addMinutes(5), function () {
            return User::role('admin')
                ->select(['id', 'name', 'email', 'status'])
                ->withCount('agents')
                ->latest()
                ->take(5)
                ->get();
        });

        $recentAgents = Cache::remember('super_admin.dashboard.recent_agents', now()->addMinutes(5), function () {
            return User::role('agent')
                ->select(['id', 'name', 'email', 'status', 'admin_id'])
                ->with(['admin:id,name'])
                ->latest()
                ->take(5)
                ->get();
        });

        $recentChannels = Cache::remember('super_admin.dashboard.recent_channels', now()->addMinutes(5), function () {
            return Channel::select(['id', 'name', 'type', 'is_active'])
                ->withCount('admins')
                ->latest()
                ->take(5)
                ->get();
        });

        return view('super-admin.dashboard', array_merge($metrics, [
            'recentAdmins' => $recentAdmins,
            'recentAgents' => $recentAgents,
            'recentChannels' => $recentChannels,
        ]));
    }
}

