@extends('layouts.master')

@section('title', 'View Department - ' . $department->department_name)

@php
    // Determine route prefix based on current route (manage.* or super-admin.*)
    $routePrefix = str_starts_with(request()->route()->getName(), 'manage.') ? 'manage' : 'super-admin';
    $isSuperAdmin = $routePrefix === 'super-admin';
@endphp

@section('content')
<div class="container-fluid">
    {{-- <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">View Department</h4>
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        @if($isSuperAdmin)
                            <li class="breadcrumb-item"><a href="{{ route('super-admin.dashboard') }}">Super Admin</a></li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                        @endif
                        <li class="breadcrumb-item"><a href="{{ route($routePrefix . '.departments.index') }}">Departments</a></li>
                        <li class="breadcrumb-item active">{{ $department->department_name }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </div> --}}

    <!-- Department Details Card -->
    <div class="row">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">
                        <i class="mdi mdi-office-building me-2"></i>Department Details
                    </h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="avatar-xl mx-auto rounded-circle bg-primary d-flex align-items-center justify-content-center">
                            <span class="text-white display-4">{{ strtoupper(substr($department->department_name, 0, 2)) }}</span>
                        </div>
                        <h4 class="mt-3 mb-1">{{ $department->department_name }}</h4>
                        <span class="badge {{ $department->is_active ? 'bg-success' : 'bg-secondary' }} fs-6">
                            {{ $department->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label class="text-muted small">Department ID</label>
                        <p class="mb-0 fw-bold">#{{ $department->id }}</p>
                    </div>

                    @if($department->lead_id_prefix)
                    <div class="mb-3">
                        <label class="text-muted small">Lead ID Prefix</label>
                        <p class="mb-0"><code class="bg-light px-2 py-1 rounded">{{ $department->lead_id_prefix }}</code></p>
                    </div>
                    @endif

                    @if($department->description)
                    <div class="mb-3">
                        <label class="text-muted small">Description</label>
                        <p class="mb-0">{{ $department->description }}</p>
                    </div>
                    @endif

                    <div class="mb-3">
                        <label class="text-muted small">Created At</label>
                        <p class="mb-0">{{ $department->created_at->format('M d, Y h:i A') }}</p>
                    </div>

                    @if($department->creator)
                    <div class="mb-3">
                        <label class="text-muted small">Created By</label>
                        <p class="mb-0">{{ $department->creator->name }}</p>
                    </div>
                    @endif
                </div>
                <div class="card-footer bg-light">
                    <div class="d-flex gap-2">
                        @can('edit departments')
                        <a href="{{ route($routePrefix . '.departments.edit', $department->id) }}" class="btn btn-success btn-sm flex-fill">
                            <i class="mdi mdi-pencil me-1"></i> Edit
                        </a>
                        @endcan
                        <a href="{{ route($routePrefix . '.departments.index') }}" class="btn btn-secondary btn-sm flex-fill">
                            <i class="mdi mdi-arrow-left me-1"></i> Back
                        </a>
                    </div>
                </div>
            </div>

            <!-- Company Card -->
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="card-title mb-0">
                        <i class="mdi mdi-domain me-2"></i>Company
                    </h5>
                </div>
                <div class="card-body">
                    @if($department->company)
                    <div class="d-flex align-items-center">
                        <div class="avatar-md rounded-circle bg-info d-flex align-items-center justify-content-center me-3">
                            <span class="text-white fw-bold">{{ strtoupper(substr($department->company->company_name, 0, 2)) }}</span>
                        </div>
                        <div>
                            <h5 class="mb-1">{{ $department->company->company_name }}</h5>
                            @if($department->company->email)
                            <p class="text-muted mb-0 small">
                                <i class="mdi mdi-email me-1"></i>{{ $department->company->email }}
                            </p>
                            @endif
                            @if($department->company->phone)
                            <p class="text-muted mb-0 small">
                                <i class="mdi mdi-phone me-1"></i>{{ $department->company->phone }}
                            </p>
                            @endif
                        </div>
                    </div>
                    @else
                    <div class="text-center text-muted py-3">
                        <i class="mdi mdi-domain-off mdi-36px"></i>
                        <p class="mb-0 mt-2">No company assigned</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Statistics Row -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h2 class="mb-1">{{ $department->users->count() }}</h2>
                            <p class="mb-0"><i class="mdi mdi-account-group me-1"></i>Users</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h2 class="mb-1">{{ $department->accessibleChannels->count() }}</h2>
                            <p class="mb-0"><i class="mdi mdi-forum me-1"></i>Channels</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h2 class="mb-1">{{ $department->clients->count() ?? 0 }}</h2>
                            <p class="mb-0"><i class="mdi mdi-account-multiple me-1"></i>Clients</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Channels Card -->
            <div class="card">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="mdi mdi-forum me-2"></i>Channels ({{ $department->accessibleChannels->count() }})
                    </h5>
                </div>
                <div class="card-body">
                    @if($department->accessibleChannels->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Channel Name</th>
                                    <th>Type</th>
                                    <th>Short Code</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($department->accessibleChannels as $channel)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm rounded-circle bg-success d-flex align-items-center justify-content-center me-2">
                                                @php
                                                    $icon = match($channel->type) {
                                                        'whatsapp', 'whatsapp_direct' => 'mdi-whatsapp',
                                                        'telegram' => 'mdi-telegram',
                                                        'email' => 'mdi-email',
                                                        'facebook' => 'mdi-facebook',
                                                        'website' => 'mdi-web',
                                                        default => 'mdi-forum'
                                                    };
                                                @endphp
                                                <i class="mdi {{ $icon }} text-white"></i>
                                            </div>
                                            <strong>{{ $channel->name }}</strong>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $channel->type)) }}</span>
                                    </td>
                                    <td>
                                        @if($channel->short_code)
                                        <code>{{ $channel->short_code }}</code>
                                        @else
                                        <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge {{ $channel->is_active ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $channel->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center text-muted py-4">
                        <i class="mdi mdi-forum-outline mdi-48px"></i>
                        <p class="mb-0 mt-2">No channels assigned to this department</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Users Card -->
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">
                        <i class="mdi mdi-account-group me-2"></i>Users ({{ $department->users->count() }})
                    </h5>
                </div>
                <div class="card-body">
                    @if($department->users->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Assigned At</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($department->users as $user)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm rounded-circle bg-primary d-flex align-items-center justify-content-center me-2">
                                                <span class="text-white">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                            </div>
                                            <div>
                                                <strong>{{ $user->name }}</strong>
                                                @if($user->username)
                                                <br><small class="text-muted">@{{ $user->username }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        @foreach($user->roles as $role)
                                        <span class="badge bg-{{ $role->name === 'super_admin' ? 'danger' : ($role->name === 'admin' ? 'primary' : 'info') }}">
                                            {{ ucfirst(str_replace('_', ' ', $role->name)) }}
                                        </span>
                                        @endforeach
                                    </td>
                                    <td>
                                        <span class="badge {{ $user->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                            {{ ucfirst($user->status) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($user->pivot && $user->pivot->assigned_at)
                                        <small class="text-muted">{{ \Carbon\Carbon::parse($user->pivot->assigned_at)->format('M d, Y') }}</small>
                                        @else
                                        <small class="text-muted">-</small>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center text-muted py-4">
                        <i class="mdi mdi-account-group-outline mdi-48px"></i>
                        <p class="mb-0 mt-2">No users assigned to this department</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-xl {
    width: 100px;
    height: 100px;
    font-size: 2.5rem;
}
.avatar-md {
    width: 50px;
    height: 50px;
}
.avatar-sm {
    width: 36px;
    height: 36px;
}
</style>
@endsection

