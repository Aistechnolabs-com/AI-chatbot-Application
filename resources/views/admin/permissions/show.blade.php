@extends('layouts.master')

@section('title', 'Permission Details')

@section('content')

    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h4 class="card-title">Permission Details: {{ ucwords(str_replace('_', ' ', $permission->name)) }}</h4>
        </div>
        <div class="col-md-6">
            <div class="d-flex gap-2 justify-content-md-end flex-wrap">
            @can('edit roles')
                <a href="{{ route('admin.permissions.edit', $permission) }}" class="btn-gradient-primary btn btn-sm mb-3">
                    <i class="mdi mdi-pencil"></i> Edit Permission
                </a>
            @endcan
            <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary btn-sm mb-3">
                <i class="mdi mdi-arrow-left"></i> Back to Permissions
            </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 ">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="card border">
                                <div class="card-header">
                                    <h5 class="mb-0">Permission Information</h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-borderless">
                                        <tr>
                                            <td><strong>ID:</strong></td>
                                            <td>{{ $permission->id }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Name:</strong></td>
                                            <td>
                                                <span class="badge badge-primary">
                                                    {{ ucwords(str_replace('_', ' ', $permission->name)) }}
                                                </span>
                                            </td>
                                        </tr>
                                        <!-- <tr>
                                            <td><strong>Guard:</strong></td>
                                            <td>{{ $permission->guard_name }}</td>
                                        </tr> -->
                                        <tr>
                                            <td><strong>Created:</strong></td>
                                            <td>{{ $permission->created_at->format('M d, Y H:i:s') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Updated:</strong></td>
                                            <td>{{ $permission->updated_at->format('M d, Y H:i:s') }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Assigned Roles:</strong></td>
                                            <td>
                                                <span class="badge badge-success">{{ $permission->roles->count() }}
                                                    roles</span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card border">
                                <div class="card-header">
                                    <h5 class="mb-0">Assigned Roles ({{ $permission->roles->count() }})</h5>
                                </div>
                                <div class="card-body">
                                    @if ($permission->roles->count() > 0)
                                        <div class="list-group">
                                            @foreach ($permission->roles as $role)
                                                <div
                                                    class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-3">
                                                    <div>
                                                        <span
                                                            class="badge badge-{{ $role->name === 'admin' ? 'danger' : 'info' }} me-2">
                                                            {{ ucfirst($role->name) }}
                                                        </span>
                                                        <small class="text-muted">{{ $role->users->count() }} users</small>
                                                    </div>
                                                    <a href="{{ route('admin.roles.show', $role) }}"
                                                        class="btn btn-outline-info">
                                                        <i class="mdi mdi-eye"></i> View Role
                                                    </a>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="text-center text-muted">
                                            <i class="mdi mdi-alert-circle-outline" style="font-size: 3rem;"></i>
                                            <p class="mt-2">No roles assigned to this permission.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($permission->roles->count() > 0)
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card border">
                                    <div class="card-header">
                                        <h5 class="mb-0">Users with this Permission</h5>
                                    </div>
                                    <div class="card-body">
                                        @php
                                            $users = collect();
                                            foreach ($permission->roles as $role) {
                                                $users = $users->merge($role->users);
                                            }
                                            $users = $users->unique('id');
                                        @endphp

                                        @if ($users->count() > 0)
                                            <div class="table-responsive">
                                                <table class="table table-hover">
                                                    <thead>
                                                        <tr>
                                                            <th>Name</th>
                                                            <th>Email</th>
                                                            <th>Username</th>
                                                            <th>Roles</th>
                                                            <th>Status</th>
                                                            <th>Last Login</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($users as $user)
                                                            <tr>
                                                                <td>{{ $user->name }}</td>
                                                                <td>{{ $user->email }}</td>
                                                                <td>{{ $user->username }}</td>
                                                                <td>
                                                                    @foreach ($user->roles as $role)
                                                                        <span
                                                                            class="badge badge-{{ $role->name === 'admin' ? 'danger' : 'info' }} me-1">
                                                                            {{ ucfirst($role->name) }}
                                                                        </span>
                                                                    @endforeach
                                                                </td>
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
                                        @else
                                            <div class="text-center text-muted">
                                                <p>No users found with this permission.</p>
                                            </div>
                                        @endif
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
