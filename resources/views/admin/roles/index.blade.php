@extends('layouts.master')

@section('title', 'Roles Management')

@section('content')

                    <!-- Header Section -->
                    <div class="row align-items-center">
                        <div class="col-md-6 mb-3">
                            <h4 class="card-title mb-1">Roles Management</h4>
                            <p class="text-muted mb-0">Manage user roles and their permissions</p>
                        </div>
                        <div class="col-md-6 text-md-end mb-3">
                        @can('create roles')
                            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
                                <i class="mdi mdi-plus me-2"></i> Create New Role
                            </a>
                        @endcan
                        </div>
                    </div>

                    <!-- Alert Messages -->
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-check-circle me-2"></i>
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-alert-circle me-2"></i>
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Stats Cards -->
                    <div class="row mb-4 g-3">
                        <div class="col-12 col-sm-6 col-lg-6">
                            <div class="card bg-primary text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Roles</h6>
                                            <h3 class="mb-0">{{ $stats['total'] ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-shield-account fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- <div class="col-12 col-sm-6 col-lg-6">
                            <div class="card bg-success text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Editable Roles</h6>
                                            <h3 class="mb-0">{{ $roles->where('name', '!=', 'admin')->where('name', '!=', 'super_admin')->count() }}</h3>
                                        </div>
                                        <i class="mdi mdi-shield-check fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div> --}}
                        {{-- <div class="col-12 col-sm-6 col-lg-6">
                            <div class="card bg-warning text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Protected Roles</h6>
                                            <h3 class="mb-0">{{ $roles->filter(function($role) { return $role->name === 'admin' || $role->name === 'super_admin'; })->count() }}</h3>
                                        </div>
                                        <i class="mdi mdi-shield-lock fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div> --}}
                        <div class="col-12 col-sm-6 col-lg-6">
                            <div class="card bg-info text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Users</h6>
                                            <h3 class="mb-0">
                                                {{ $roles->sum(function ($role) {return $role->users->count();}) }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-group fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Roles Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">S.No</th>
                                    <th>Role Name</th>
                                    <th>Permissions</th>
                                    <th>Users</th>
                                    <th>Created</th>
                                    <th class="text-center" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($roles as $role)
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $role->id }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="mdi mdi-shield-account me-2 text-primary"></i>
                                                <div>
                                                    <h6 class="mb-0">{{ ucfirst($role->name) }}</h6>
                                                    @if ($role->name === 'super_admin')
                                                        <small class="text-danger">
                                                            <i class="mdi mdi-shield-lock me-1"></i>Protected Role
                                                        </small>
                                                    @elseif ($role->name === 'admin')
                                                        @if(auth()->user()->isSuperAdmin())
                                                            <small class="text-warning">
                                                                <i class="mdi mdi-shield-account me-1"></i>Super Admin Editable
                                                            </small>
                                                        @else
                                                            <small class="text-danger">
                                                                <i class="mdi mdi-shield-lock me-1"></i>Protected Role
                                                            </small>
                                                        @endif
                                                    @else
                                                        <small class="text-success">
                                                            <i class="mdi mdi-shield-check me-1"></i>Editable Role
                                                        </small>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($role->permissions->count() > 0)
                                                <div class="d-flex align-items-center">

                                                    <button type="button" class="btn btn-outline-info btn-sm"
                                                        data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="{{ $role->permissions->pluck('name')->implode(', ') }}">
                                                        <i class="mdi mdi-eye"></i>
                                                    </button>
                                                    <span class="badge bg-success ms-2">
                                                        {{ $role->permissions->count() }} permissions
                                                    </span>
                                                </div>
                                            @else
                                                <span class="badge bg-warning text-dark">
                                                    <i class="mdi mdi-alert me-1"></i>No permissions
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">

                                                @if ($role->users->count() > 0)
                                                    <button type="button" class="btn btn-outline-primary btn-sm"
                                                        data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="{{ $role->users->pluck('name')->implode(', ') }}">
                                                        <i class="mdi mdi-account-multiple"></i>
                                                    </button>
                                                @endif
                                                <span class="badge bg-primary ms-2">
                                                    {{ $role->users->count() }} users
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <i class="mdi mdi-calendar me-1"></i>
                                                {{ $role->created_at->format('M d, Y') }}
                                            </small>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-light btn-sm dropdown-toggle" type="button"
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="mdi mdi-dots-horizontal"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    @can('view roles')
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('admin.roles.show', $role) }}">
                                                            <i class="mdi mdi-eye me-2"></i>View
                                                        </a>
                                                    </li>
                                                    @endcan
                                                    @can('edit roles')
                                                    <li>
                                                        @if ($role->name === 'super_admin')
                                                            <span class="dropdown-item disabled">
                                                                <i class="mdi mdi-pencil-off me-2"></i>Cannot Edit Super Admin Role
                                                            </span>
                                                        @elseif ($role->name === 'admin' && !auth()->user()->isSuperAdmin())
                                                            <span class="dropdown-item disabled">
                                                                <i class="mdi mdi-pencil-off me-2"></i>Super Admin Only
                                                            </span>
                                                        @else
                                                            <a class="dropdown-item" href="{{ route('admin.roles.edit', $role) }}">
                                                                <i class="mdi mdi-pencil me-2"></i>Edit
                                                            </a>
                                                        @endif
                                                    </li>
                                                    @endcan
                                                    @can('delete roles')
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        @if ($role->name === 'super_admin')
                                                            <span class="dropdown-item disabled">
                                                                <i class="mdi mdi-delete-off me-2"></i>Cannot Delete Super Admin Role
                                                            </span>
                                                        @elseif ($role->name === 'admin' && !auth()->user()->isSuperAdmin())
                                                            <span class="dropdown-item disabled">
                                                                <i class="mdi mdi-delete-off me-2"></i>Super Admin Only
                                                            </span>
                                                        @elseif ($role->users->count() > 0)
                                                            <span class="dropdown-item disabled">
                                                                <i class="mdi mdi-delete-off me-2"></i>Role Has Users
                                                            </span>
                                                        @else
                                                            <form action="{{ route('admin.roles.destroy', $role) }}" method="POST"
                                                                class="d-inline w-100"
                                                                onsubmit="return confirm('Are you sure you want to delete this role? This action cannot be undone.')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="dropdown-item text-danger">
                                                                    <i class="mdi mdi-delete me-2"></i>Delete
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="mdi mdi-shield-off fs-1 mb-3"></i>
                                                <h6>No roles found</h6>
                                                <p class="mb-0">Create your first role to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if ($roles->hasPages())
                        <div>
                            {{ $roles->links('pagination::bootstrap-5') }}
                        </div>
                    @endif

                    <!-- Quick Actions -->
                    <div class="mt-4">
                        <div class="card border-0">
                            <div class="card-body">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-sm-6 col-lg-8">
                                        <h6 class="mb-2">
                                            <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                            Quick Actions
                                        </h6>
                                        <p class="text-muted mb-0">
                                            Manage role permissions and assignments from the admin panel.
                                        </p>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-4 text-md-end">
                                        @can('assign roles')
                                        <a href="{{ route('admin.permissions.assignments') }}"
                                            class="btn btn-outline-primary btn-sm me-2 mb-3">
                                            <i class="mdi mdi-account-key me-2"></i>Role Assignments
                                        </a>
                                        @endcan
                                        <a href="{{ route('admin.permissions.index') }}"
                                            class="btn btn-outline-secondary btn-sm me-2 mb-3">
                                            <i class="mdi mdi-shield-key me-2"></i>Manage Permissions
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

@endsection

@push('scripts')
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
@endpush
