@extends('layouts.master')

@section('title', 'Permissions Management')
@section('content')
    <!-- Header Section -->
    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h3. class="font-weight-bold">Permissions Management</h3.>
            <p class="text-muted mb-0">Manage system permissions and their assignments</p>
        </div>
        <div class="col-md-6">
            <div class="d-flex gap-2 justify-content-md-end flex-wrap">
            @can('assign roles')
                <a href="{{ route('admin.permissions.assignments') }}" class="btn btn-gradient-primary mb-3">
                    <i class="mdi mdi-account-key me-2"></i> Role Assignments
                </a>
            @endcan
            <!-- @can('create roles')
                <a href="{{ route('admin.permissions.create') }}" class="btn btn-primary mb-3">
                    <i class="mdi mdi-plus me-2"></i> Create Permission
                </a>
            @endcan -->
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">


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
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-primary text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Permissions</h6>
                                            <h3 class="mb-0">{{ $stats['total'] ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-shield-key fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-success text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Assigned Permissions</h6>
                                            <h3 class="mb-0">{{ $stats['assigned'] ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-shield-check fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-warning text-white border-0 h-100   ">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Unassigned Permissions</h6>
                                            <h3 class="mb-0">{{ $stats['unassigned'] ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-shield-alert fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-info text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Assignments</h6>
                                            <h3 class="mb-0">{{ $permissions->sum('roles_count') }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-multiple-check fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Permissions Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">S.No</th>
                                    <th>Permission Name</th>
                                    <!-- <th>Guard</th> -->
                                    <th>Assigned Roles</th>
                                    <th>Created</th>
                                    <th class="text-center" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($permissions as $permission)
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $permission->id }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="mdi mdi-shield-key me-2 text-primary"></i>
                                                <div>
                                                    <h6 class="mb-0">
                                                        {{ ucwords(str_replace('_', ' ', $permission->name)) }}</h6>
                                                    <small class="text-muted">{{ $permission->name }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <!-- <td>
                                            <span class="badge bg-secondary">
                                                <i class="mdi mdi-shield me-1"></i>{{ $permission->guard_name }}
                                            </span>
                                        </td> -->
                                        <td>
                                            @if ($permission->roles->count() > 0)
                                                <div class="d-flex align-items-center">
                                                    <span class="badge bg-success me-2">
                                                        {{ $permission->roles->count() }} roles
                                                    </span>
                                                    <button type="button" class="btn btn-outline-info btn-sm"
                                                        data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="{{ $permission->roles->pluck('name')->implode(', ') }}">
                                                        <i class="mdi mdi-eye"></i>
                                                    </button>
                                                </div>
                                            @else
                                                <span class="badge bg-warning text-dark">
                                                    <i class="mdi mdi-alert me-1"></i>No roles
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <i class="mdi mdi-calendar me-1"></i>
                                                {{ $permission->created_at->format('M d, Y') }}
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
                                                        <a class="dropdown-item" href="{{ route('admin.permissions.show', $permission) }}">
                                                            <i class="mdi mdi-eye me-2"></i>View
                                                        </a>
                                                    </li>
                                                    @endcan
                                                    @can('edit roles')
                                                    <li>
                                                        <!-- <a class="dropdown-item" href="{{ route('admin.permissions.edit', $permission) }}">
                                                            <i class="mdi mdi-pencil me-2"></i>Edit
                                                        </a> -->
                                                        <span class="dropdown-item disabled">
                                                                <i class="mdi mdi-edit-off me-2"></i>Cannot Edit Permission
                                                            </span>
                                                    </li>
                                                    @endcan
                                                    @can('delete roles')
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        @if ($permission->roles->count() === 0)
                                                            <form action="{{ route('admin.permissions.destroy', $permission) }}" method="POST"
                                                                class="d-inline w-100"
                                                                onsubmit="return confirm('Are you sure you want to delete this permission? This action cannot be undone.')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="dropdown-item text-danger">
                                                                    <i class="mdi mdi-delete me-2"></i>Delete
                                                                </button>
                                                            </form>
                                                        @else
                                                            <span class="dropdown-item disabled">
                                                                <i class="mdi mdi-delete-off me-2"></i>Permission In Use
                                                            </span>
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
                                                <h6>No permissions found</h6>
                                                <p class="mb-0">Create your first permission to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if ($permissions->hasPages())
                        <div>
                            {{ $permissions->links('pagination::bootstrap-5') }}
                        </div>
                    @endif

                    <!-- Quick Actions -->
                    <div class="mt-4">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-sm-6 col-lg-8">
                                        <h6 class="mb-2">
                                            <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                            Quick Actions
                                        </h6>
                                        <p class="text-muted mb-0">
                                            Manage role assignments and create new permissions from the admin panel.
                                        </p>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-4 text-md-end">
                                        @can('view roles')
                                        <a href="{{ route('admin.roles.index') }}"
                                            class="btn btn-outline-primary btn-sm me-2 mb-3">
                                            <i class="mdi mdi-shield-account me-2"></i>Manage Roles
                                        </a>
                                        @endcan
                                        @can('assign roles')
                                        <a href="{{ route('admin.permissions.assignments') }}"
                                            class="btn btn-outline-info btn-sm me-2 mb-3">
                                            <i class="mdi mdi-account-key me-2"></i>Role Assignments
                                        </a>
                                        @endcan
                                    </div>
                                </div>
                            </div>
                        </div>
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
