@extends('layouts.master')

@section('title', 'Super Admin Dashboard')

@section('content')

<div class="row">
    <div class="col-12">
    <div class="page-title-box">
        <h4 class="page-title">Super Admin Dashboard</h4>
    </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4 g-3">
    <div class="col-xl-4 col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="text-muted fw-normal mt-0 text-truncate" title="Total Admins">Total Admins</h5>
                        <h3 class="my-2 py-1">{{ $adminCount }}</h3>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="text-muted fw-normal mt-0 text-truncate" title="Total Agents">Total Agents</h5>
                        <h3 class="my-2 py-1">{{ $agentCount }}</h3>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="text-muted fw-normal mt-0 text-truncate" title="Total Channels">Total Channels</h5>
                        <h3 class="my-2 py-1">{{ $channelCount }}</h3>
            </div>
        </div>
    </div>



    <!-- <div class="col-xl-3 col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="text-muted fw-normal mt-0 text-truncate" title="Chatwoot Config">Chatwoot Config</h5>
                <h3 class="my-2 py-1">
                    @php
                        $config = App\Models\ChatwootConfiguration::getActiveConfig();
                    @endphp
                    @if($config && $config->is_active)
                        <span class="badge bg-success">Active</span>
                    @else
                        <span class="badge bg-danger">Not Set</span>
                    @endif
                </h3>
            </div>
        </div>
    </div> -->
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h4 class="header-title">Quick Actions</h4>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <a href="{{ route('super-admin.users.create-admin') }}" class="btn btn-primary w-100">
                            <i class="mdi mdi-account-plus me-1"></i> Create Admin
                        </a>
                    </div>

                    <!-- <div class="col-md-3 mb-3">
                        <a href="{{ route('super-admin.chatwoot-config.index') }}" class="btn btn-info w-100">
                            <i class="mdi mdi-cog me-1"></i> Chatwoot Config
                        </a>
                    </div> -->
                    <div class="col-md-3 mb-3">
                        <a href="{{ route('super-admin.users.index') }}" class="btn btn-warning w-100">
                            <i class="mdi mdi-account-group me-1"></i> Manage Users
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Activity -->
<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h4 class="header-title">Recent Admins</h4>
            </div>
            <div class="card-body">
                    @if($recentAdmins->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-centered mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Agents</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                    @foreach($recentAdmins as $admin)
                                <tr>
                                    <td>{{ $admin->name }}</td>
                                    <td>{{ $admin->email }}</td>
                                        <td>{{ $admin->agents_count ?? 0 }}</td>
                                    <td>
                                        <span class="badge {{ $admin->getStatusBadgeClass() }}">
                                            {{ $admin->getStatusText() }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">No admins created yet.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h4 class="header-title">Recent Agents</h4>
            </div>
            <div class="card-body">
                    @if($recentAgents->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-centered mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Admin</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                    @foreach($recentAgents as $agent)
                                <tr>
                                    <td>{{ $agent->name }}</td>
                                    <td>{{ $agent->email }}</td>
                                        <td>{{ optional($agent->admin)->name ?? 'N/A' }}</td>
                                    <td>
                                        <span class="badge {{ $agent->getStatusBadgeClass() }}">
                                            {{ $agent->getStatusText() }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">No agents created yet.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h4 class="header-title">Recent Channels</h4>
            </div>
            <div class="card-body">
                    @if($recentChannels->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm table-centered mb-0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Admins</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                    @foreach($recentChannels as $channel)
                                <tr>
                                    <td>{{ $channel->name }}</td>
                                    <td>
                                            <span class="badge bg-info">{{ ucfirst($channel->type ?? 'N/A') }}</span>
                                    </td>
                                        <td>{{ $channel->admins_count ?? 0 }}</td>
                                    <td>
                                        <span class="badge {{ $channel->is_active ? 'bg-success' : 'bg-danger' }}">
                                            {{ $channel->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">No channels created yet.</p>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
