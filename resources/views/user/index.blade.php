@extends('layouts.master')

@section('title', 'Users')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <!-- Header Section -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="card-title mb-1">Users Management</h4>
                            <p class="text-muted mb-0">Track and manage your users</p>
                        </div>
                        <a href="{{ route('crm.users.create') }}" class="btn btn-primary">
                            <i class="mdi mdi-plus me-2"></i> Add User
                        </a>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-info text-white border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1">Total Users</h6>
                                            <h3 class="mb-0">{{ $totalUsers ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-target fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1">Active Users</h6>
                                            <h3 class="mb-0">{{ $totalActiveUsers ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-trophy fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1">Inactive Users</h6>
                                            <h3 class="mb-0">{{ $totalInactiveUsers ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-clock fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1">Deleted Users</h6>
                                            <h3 class="mb-0">{{ $totalDeletedUsers ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-close-circle fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter Form -->
                    <div class="card border-0 bg-light mb-4">
                        <div class="card-body">
                            <h6 class="card-title mb-3">
                                <i class="mdi mdi-filter me-2 text-primary"></i>
                                Search & Filter
                            </h6>
                            <form method="GET" action="{{ route('crm.users.index') }}">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6 col-lg-3">
                                        <div class="mb-3">
                                            <label for="search" class="form-label">Search Users</label>
                                            <input type="text" id="search" name="search" class="form-control "
                                                placeholder="Search by name, email..."
                                                value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                                        <div class="mb-3">
                                            <label for="status" class="form-label">Status</label>
                                            <select name="status" id="status" class="form-select ">
                                                <option value="">All Status</option>
                                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                                    Active</option>
                                                <option value="inactive"
                                                    {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive
                                                </option>
                                                <option value="deleted" {{ request('status') == 'deleted' ? 'selected' : '' }}>
                                                    Deleted</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                                        <div class="mb-3">
                                            <label for="role" class="form-label">Role</label>
                                            <select name="role" id="role" class="form-select ">
                                                <option value="">All Roles</option>
                                                @foreach (\App\Models\Role::orderBy('name')->get() as $role)
                                                    <option value="{{ $role->id }}"
                                                        {{ request('role') == $role->id ? 'selected' : '' }}>
                                                        {{ $role->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-12 col-lg-3">
                                        <div class="mb-3">
                                            <label class="form-label d-none d-lg-block">&nbsp;</label>
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="mdi mdi-magnify me-1"></i> Search
                                                </button>
                                                <a href="{{ route('crm.users.index') }}" class="btn btn-outline-secondary btn-sm">
                                                    <i class="mdi mdi-refresh me-1"></i> Clear
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Leads Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">#</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Created At</th>
                                    <th class="text-center" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $user)
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $user->id }}</span>
                                        </td>
                                        <td>
                                            @if ($user->name)
                                                <div class="d-flex align-items-center">
                                                    <i class="mdi mdi-account me-2 text-success"></i>
                                                    <div>
                                                        <h6 class="mb-0">
                                                            <a href="{{ route('crm.clients.show', $user) }}"
                                                                class="text-decoration-none">
                                                                {{ $user->name }}
                                                            </a>
                                                        </h6>
                                                        <small class="text-muted">{{ $user->email }}</small>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted">
                                                    <i class="mdi mdi-account-off me-1"></i>No user assigned
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($user->email)
                                                <div>
                                                    <h6 class="mb-1">{{ Str::limit($user->email, 40) }}</h6>
                                                    @if (strlen($user->email) > 40)
                                                        <small
                                                            class="text-muted">{{ Str::limit($user->email, 80) }}</small>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-muted">
                                                    <i class="mdi mdi-text-off me-1"></i>No email
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($user->role)
                                                <span class="badge bg-success">
                                                    <i class="mdi mdi-trophy me-1"></i>{{ $user->role->name }}
                                                </span>
                                            @else
                                                <span class="badge bg-danger">
                                                    <i class="mdi mdi-close-circle me-1"></i>No role
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($user->status)
                                                <span class="badge bg-info">
                                                    <i class="mdi mdi-star me-1"></i>{{ $user->status }}
                                                </span>
                                            @else
                                                <span class="badge bg-primary">
                                                        <i class="mdi mdi-phone me-1"></i>No status
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-warning text-dark">
                                                <i class="mdi mdi-check-circle me-1"></i>{{ $user->created_at->format('M d, Y') }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($user->role)
                                                <div class="d-flex align-items-center">
                                                    <i class="mdi mdi-source-branch me-1 text-primary"></i>
                                                    <span>{{ $user->role->name }}</span>
                                                </div>
                                            @else
                                                <span class="text-muted">
                                                    <i class="mdi mdi-source-branch-off me-1"></i>No role
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <i class="mdi mdi-calendar me-1"></i>
                                                {{ $user->created_at->format('M d, Y') }}
                                            </small>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-light btn-sm dropdown-toggle" type="button"
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="mdi mdi-dots-horizontal"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('crm.leads.show', $user) }}">
                                                            <i class="mdi mdi-eye me-2"></i>View
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('crm.leads.edit', $user) }}">
                                                            <i class="mdi mdi-pencil me-2"></i>Edit
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form action="{{ route('crm.leads.destroy', $user) }}" method="POST"
                                                            class="d-inline w-100"
                                                            onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger">
                                                                <i class="mdi mdi-delete me-2"></i>Delete
                                                            </button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="mdi mdi-target-off fs-1 mb-3"></i>
                                                <h6>No users found</h6>
                                                <p class="mb-0">Create your first user to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if ($users->hasPages())
                        <div>
                            {{ $users->links('pagination::bootstrap-5') }}
                        </div>
                    @endif

                    <!-- Quick Actions -->
                    <div class="mt-4">
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h6 class="mb-2">
                                            <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                            Quick Actions
                                        </h6>
                                        <p class="text-muted mb-0">
                                            Manage your users and related CRM data efficiently.
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-md-end">
                                        <a href="{{ route('crm.users.index') }}"
                                            class="btn btn-outline-success btn-sm me-2">
                                            <i class="mdi mdi-account-group me-2"></i>Manage Users
                                        </a>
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
