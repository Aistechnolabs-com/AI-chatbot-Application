@extends('layouts.master')

@section('title', 'Users Management')

@section('content')
    <!-- Header Section -->
        <div class="row align-items-center">
            <div class="col-md-6 mb-3">
                <h4 class="card-title mb-1">Users Management</h4>
                <p class="text-muted mb-0">Manage system users and their roles</p>
                <!-- <button onclick="alert('Basic JS works! Time: ' + Date.now())" class="btn btn-sm btn-warning mt-1">Test Basic JS</button>
                <button onclick="testDeleteFunction()" class="btn btn-sm btn-info mt-1">Test Function</button> -->
            </div>
            <div class="col-md-6 text-md-end mb-3">
                @can('create users')
                <a href="{{ route('crm.users.create') }}" class="btn btn-primary btn-sm">
                    <i class="mdi mdi-plus me-2"></i> Add User
                </a>
                @endcan
            </div>
        </div>


    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    

                    <!-- Statistics Cards -->
                    <div class="row mb-4 g-3">
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-primary text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Users</h6>
                                            <h3 class="mb-0">{{ $totalUsers }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-group fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-success text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Active Users</h6>
                                            <h3 class="mb-0">{{ $totalActiveUsers }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-check fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-warning text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Inactive Users</h6>
                                            <h3 class="mb-0">{{ $totalInactiveUsers }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-clock fs-1 opacity-75"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6 col-lg-6 col-xl-3">
                            <div class="card bg-info text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Admins</h6>
                                            <h3 class="mb-0">{{ $totalAdmins }}</h3>
                                        </div>
                                        <i class="mdi mdi-shield-account fs-1 opacity-75"></i>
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
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="mb-3">
                                            <label for="search" class="form-label">Search Users</label>
                                            <input type="text" id="search" name="search" class="form-control form-control-sm"
                                                placeholder="Search by name, email, username..."
                                                value="{{ request('search') }}">
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="mb-3">
                                            <label for="status" class="form-label">Status</label>
                                            <select name="status" id="status" class="form-select form-select-sm">
                                                <option value="">All Status</option>
                                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                                    Active</option>
                                                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                                    Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-3">
                                        <div class="mb-3">
                                            <label for="role" class="form-label">Role</label>
                                            <select name="role" id="role" class="form-select form-select-sm">
                                                <option value="">All Roles</option>
                                                @foreach($roles as $r)
                                                    <option value="{{ $r->name }}" {{ request('role') == $r->name ? 'selected' : '' }}>
                                                        {{ ucwords(str_replace('_', ' ', $r->name)) }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-12 col-lg-3">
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

                    <!-- Users Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">S. No</th>
                                    <th>User</th>
                                    <th>Contact Info</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th class="text-center" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $index => $user)
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $users->firstItem() + $index }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm me-3">
                                                    <div class="avatar-title bg-primary rounded-circle">
                                                        <i class="mdi mdi-account text-white"></i>
                                                    </div>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0">{{ $user->name }}</h6>
                                                    <small class="text-muted">{{ $user->username }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <div class="mb-1">
                                                    <i class="mdi mdi-email me-1 text-primary"></i>
                                                    <span>{{ $user->email }}</span>
                                                </div>
                                                @if($user->phone)
                                                <div>
                                                    <i class="mdi mdi-phone me-1 text-success"></i>
                                                    <span>{{ $user->phone }}</span>
                                                </div>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            @php
                                                $userRole = $user->roles->first();
                                            @endphp
                                            @if($user->hasRole('super_admin'))
                                                <span class="badge bg-primary">
                                                    <i class="mdi mdi-crown me-1"></i>Super Admin
                                                </span>
                                            @elseif($user->hasRole('admin'))
                                                <span class="badge bg-danger">
                                                    <i class="mdi mdi-shield-account me-1"></i>Admin
                                                </span>
                                            @elseif($user->hasRole('agent'))
                                                <span class="badge bg-success">
                                                    <i class="mdi mdi-account me-1"></i>Agent
                                                </span>
                                            @elseif($userRole)
                                                <span class="badge bg-info">
                                                    <i class="mdi mdi-tag-account me-1"></i>{{ ucwords(str_replace('_', ' ', $userRole->name)) }}
                                                </span>
                                            @else
                                                <span class="badge bg-warning">
                                                    <i class="mdi mdi-help-circle me-1"></i>No Role
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($user->status == 'active')
                                                <span class="badge bg-success">
                                                    <i class="mdi mdi-check-circle me-1"></i>Active
                                                </span>
                                            @else
                                                <span class="badge bg-warning">
                                                    <i class="mdi mdi-clock me-1"></i>Inactive
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($user->last_login_at)
                                                <small class="text-muted">
                                                    <i class="mdi mdi-calendar me-1"></i>
                                                    {{ $user->last_login_at->format('M d, Y H:i') }}
                                                </small>
                                            @else
                                                <small class="text-muted">
                                                    <i class="mdi mdi-calendar-blank me-1"></i>
                                                    Never logged in
                                                </small>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-light btn-sm dropdown-toggle" type="button"
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="mdi mdi-dots-horizontal"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    @can('view users')
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('crm.users.show', $user) }}">
                                                            <i class="mdi mdi-eye me-2"></i>View
                                                        </a>
                                                    </li>
                                                    @endcan
                                                    @can('edit users')
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('crm.users.edit', $user) }}">
                                                            <i class="mdi mdi-pencil me-2"></i>Edit
                                                        </a>
                                                    </li>
                                                    @endcan
                                                    @can('delete users')
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <button type="button" class="dropdown-item text-danger"
                                                            onclick="handleDeleteClick({{ $user->id }}, '{{ addslashes($user->name) }}')">
                                                            <i class="mdi mdi-delete me-2"></i>Delete
                                                        </button>

                                                        {{-- Fallback form in case AJAX fails --}}
                                                        <form id="delete-form-{{ $user->id }}" action="{{ route('crm.users.destroy', $user) }}" method="POST" style="display: none;">
                                                            @csrf
                                                            @method('DELETE')
                                                        </form>
                                                    </li>
                                                    @endcan
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="mdi mdi-account-group-off fs-1 mb-3"></i>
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
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-sm-6 col-lg-8">
                                        <h6 class="mb-2">
                                            <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                            Quick Actions
                                        </h6>
                                        <p class="text-muted mb-0">
                                            Manage user roles, permissions, and system access efficiently.
                                        </p>
                                    </div>
                                    <div class="col-12 col-sm-6 col-lg-4 text-md-end">
                                        @can('view roles')
                                        <a href="{{ route('admin.roles.index') }}"
                                            class="btn btn-outline-primary btn-sm me-2 mb-3">
                                            <i class="mdi mdi-shield-account me-2"></i>Manage Roles
                                        </a>
                                        @endcan
                                        @can('view permissions')
                                        <a href="{{ route('admin.permissions.index') }}"
                                            class="btn btn-outline-info btn-sm me-2 mb-3">
                                            <i class="mdi mdi-key me-2"></i>Manage Permissions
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

    <script>
    console.log('Admin users script loaded successfully - timestamp: ' + Date.now());

    // Test function
    window.testDeleteFunction = function() {
        alert('JavaScript is working! deleteUser function: ' + (typeof deleteUser) + ' - Time: ' + Date.now());
    };

    // Handle delete button click
    function handleDeleteClick(userId, userName) {
        event.stopPropagation();
        console.log('Delete button clicked for user', userId, userName);
        deleteUser(userId, userName);
    }

    // Delete user function with AJAX
    function deleteUser(userId, userName) {
        console.log('deleteUser function called with:', userId, userName);

        if (typeof Swal === 'undefined') {
            console.error('SweetAlert2 not loaded!');
            alert('SweetAlert2 not loaded. Please refresh the page.');
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: `Are you sure you want to delete user "${userName}"? This action cannot be undone.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading
                Swal.fire({
                    title: 'Deleting...',
                    text: 'Please wait while we delete the user.',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Make AJAX request
                console.log('Making AJAX request to:', `/crm/users/${userId}`);
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                console.log('CSRF Token:', csrfToken ? 'Found' : 'NOT FOUND');

                fetch(`/crm/users/${userId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken || '',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    console.log('Response headers:', response.headers);
                    return response.json();
                })
                .then(data => {
                    console.log('Response data:', data);
                    Swal.close(); // Close loading

                    if (data.success) {
                        // Success - reload page to show updated list
                        Swal.fire({
                            icon: 'success',
                            title: 'Deleted!',
                            text: data.message || 'User deleted successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        // Error
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: data.message || data.error || 'Failed to delete user.',
                            confirmButtonText: 'OK'
                        });
                    }
                })
                .catch(error => {
                    console.error('Delete error:', error);
                    Swal.close(); // Close loading

                    // Fallback: submit the form instead
                    console.log('AJAX failed, falling back to form submission');
                    document.getElementById('delete-form-' + userId).submit();
                });
            }
        });
    }

    // Show Laravel session messages (for non-AJAX responses)
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Flash message script loaded');

        @if(session('success'))
            console.log('Showing success message:', '{{ session('success') }}');
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '{{ session('success') }}',
                showConfirmButton: false,
                timer: 3000,
                toast: true,
                position: 'top-end'
            });
        @endif

        @if(session('error'))
            console.log('Showing error message:', '{{ session('error') }}');
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: '{{ session('error') }}',
                showConfirmButton: true,
                confirmButtonText: 'OK'
            });
        @endif
    });
    </script>
@endsection

@push('scripts')
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>

