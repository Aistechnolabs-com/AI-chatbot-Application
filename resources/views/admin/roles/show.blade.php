@extends('layouts.master')

@section('title', 'Role Details')

@section('content')

    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h4 class="card-title">Role Details: {{ ucfirst($role->name) }}</h4>
        </div>
        <div class="col-md-6 text-md-end mb-3">
            <div class="d-flex gap-2 justify-content-md-end flex-wrap">
            @can('edit roles')
                <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-gradient-primary btn-sm ">
                    <i class="mdi mdi-pencil"></i> Edit Role
                </a>
            @endcan
            <a href="{{ route('admin.roles.index') }}" class="btn btn-secondary btn-sm">
                <i class="mdi mdi-arrow-left"></i> Back to Roles
            </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card border mb-2">
                                <div class="card-header">
                                    <h5 class="mb-0">Role Information</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>ID:</strong></td>
                                            <td>{{ $role->id }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Name:</strong></td>
                                            <td>
                                                <span class="badge badge-{{ $role->name === 'admin' ? 'danger' : 'info' }}">
                                                    {{ ucfirst($role->name) }}
                                                </span>
                                            </td>
                                        </tr>
                                        <!-- <tr>
                                            <td><strong>Guard:</strong></td>
                                            <td>{{ $role->guard_name }}</td>
                                        </tr> -->
                                        <tr>
                                            <td><strong>Created:</strong></td>
                                            <td>{{ $role->created_at->format('M d, Y H:i:s') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Updated:</strong></td>
                                            <td>{{ $role->updated_at->format('M d, Y H:i:s') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Users:</strong></td>
                                            <td>
                                                <span class="badge badge-primary">{{ $role->users->count() }} users</span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card border">
                                <div class="card-header">
                                    <h5 class="mb-0">Assigned Permissions ({{ $role->permissions->count() }})</h5>
                                </div>
                                <div class="card-body">
                                    @if ($role->permissions->count() > 0)
                                        <div class="row">
                                            @php
                                                $groupedPermissions = $role->permissions->groupBy(function (
                                                    $permission,
                                                ) {
                                                    return explode(' ', $permission->name)[1] ?? 'other';
                                                });
                                            @endphp

                                            @foreach ($groupedPermissions as $group => $groupPermissions)
                                                <div class="col-md-6">
                                                    <h6 class="text-capitalize">{{ $group }} Permissions</h6>
                                                    <ul class="list-unstyled">
                                                        @foreach ($groupPermissions as $permission)
                                                            <li>
                                                                <i class="mdi mdi-check-circle text-success"></i>
                                                                {{ ucwords(str_replace('_', ' ', $permission->name)) }}
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-center text-muted">
                                            <i class="mdi mdi-alert-circle-outline" style="font-size: 3rem;"></i>
                                            <p class="mt-2">No permissions assigned to this role.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($role->users->count() > 0)
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card border">
                                    <div class="card-header">
                                        <h5 class="mb-0">Users with this Role ({{ $role->users->count() }})</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Name</th>
                                                        <th>Email</th>
                                                        <th>Username</th>
                                                        <th>Status</th>
                                                        <th>Last Login</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($role->users as $user)
                                                        <tr>
                                                            <td>{{ $user->name }}</td>
                                                            <td>{{ $user->email }}</td>
                                                            <td>{{ $user->username }}</td>
                                                            <td>
                                                                <span
                                                                    class="badge badge-{{ $user->status === 'active' ? 'success' : ($user->status === 'inactive' ? 'warning' : 'danger') }}">
                                                                    {{ ucfirst($user->status) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                {{ $user->last_login_at ? $user->last_login_at->format('M d, Y H:i') : 'Never' }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
