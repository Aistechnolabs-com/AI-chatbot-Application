@extends('layouts.master')

@section('title', 'User Management')

@section('content')

        <div class="row">
            <div class="col-12">
                <div class="page-title-box">
                    <h4 class="page-title">User Management</h4>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="card-title">Quick Actions</h5>
                            </div>
                            <div class="col-md-6 text-end">
                                <a href="{{ route('super-admin.users.create-admin') }}" class="btn btn-primary">
                                    <i class="mdi mdi-account-plus me-1"></i> Create Admin
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

          <!-- Summary Stats -->
          <div class="row mt-3">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-primary">{{ $admins->count() }}</h3>
                        <p class="text-muted mb-0">Total Admins</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-success">{{ $agentsCount }}</h3>
                        <p class="text-muted mb-0">Total Agents</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <h3 class="text-info">{{ $admins->count() + $agentsCount }}</h3>
                        <p class="text-muted mb-0">Total Users</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Admins Section -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="header-title">Admins ({{ $admins->count() }})</h4>
                    </div>
                    <div class="card-body">
                        @if($admins->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-striped table-centered mb-0">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Username</th>
                                            <th>Agents</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($admins as $admin)
                                        <tr>
                                            <td>{{ $admin->name }}</td>
                                            <td>{{ $admin->email }}</td>
                                            <td>{{ $admin->username }}</td>
                                            <td>
                                                <span class="badge bg-info">{{ $admin->agents->count() }}</span>
                                                @if($admin->agents->count() > 0)
                                                    <a href="{{ route('super-admin.users.create-agent', $admin) }}" class="btn btn-sm btn-outline-primary ms-1">
                                                        <i class="mdi mdi-plus"></i> Add Agent
                                                    </a>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge {{ $admin->getStatusBadgeClass() }}">
                                                    {{ $admin->getStatusText() }}
                                                </span>
                                            </td>
                                            <td>{{ $admin->created_at->format('M d, Y') }}</td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('super-admin.users.edit', $admin) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                    <a href="{{ route('super-admin.users.create-agent', $admin) }}" class="btn btn-sm btn-outline-success">
                                                        <i class="mdi mdi-account-plus"></i>
                                                    </a>
                                                    @if($admin->agents->count() > 0)
                                                        <a href="{{ route('super-admin.users.reassign-agents', $admin) }}" class="btn btn-sm btn-outline-warning">
                                                            <i class="mdi mdi-account-switch"></i>
                                                        </a>
                                                    @endif
                                                    <button type="button"
                                                            class="btn btn-sm btn-outline-danger revoke-admin-btn"
                                                            data-user-id="{{ $admin->id }}"
                                                            data-user-name="{{ $admin->name }}">
                                                        <i class="mdi mdi-account-arrow-down"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        @if($admin->agents->count() > 0)
                                            @foreach($admin->agents as $agent)
                                            <tr class="table-light">
                                                <td class="ps-4">
                                                    <i class="mdi mdi-subdirectory-arrow-right me-1"></i>
                                                    {{ $agent->name }}
                                                </td>
                                                <td>{{ $agent->email }}</td>
                                                <td>{{ $agent->username }}</td>
                                                <td><span class="text-muted">Agent</span></td>
                                                <td>
                                                    <span class="badge {{ $agent->getStatusBadgeClass() }}">
                                                        {{ $agent->getStatusText() }}
                                                    </span>
                                                </td>
                                                <td>{{ $agent->created_at->format('M d, Y') }}</td>
                                                <td>
                                                    <a href="{{ route('super-admin.users.edit', $agent) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            @endforeach
                                        @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-4">
                                <i class="mdi mdi-account-group mdi-48px text-muted"></i>
                                <h5 class="mt-2 text-muted">No Admins Created Yet</h5>
                                <p class="text-muted">Create your first admin to start managing your organization.</p>
                                <a href="{{ route('super-admin.users.create-admin') }}" class="btn btn-primary">
                                    <i class="mdi mdi-account-plus me-1"></i> Create First Admin
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

@endsection

@section('scripts')
<script>
// Show Laravel session messages
document.addEventListener('DOMContentLoaded', function() {
    @if(session('success'))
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
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: '{{ session('error') }}',
            showConfirmButton: true,
            confirmButtonText: 'OK'
        });
    @endif

    document.querySelectorAll('.revoke-admin-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const userId = this.dataset.userId;
            const userName = this.dataset.userName || 'this user';

            Swal.fire({
                title: 'Are you sure?',
                text: `Are you sure you want to demote ${userName} to Agent? They will lose all admin privileges.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Yes, demote',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (!result.isConfirmed) return;

                fetch(`{{ url('/super-admin/users') }}/${userId}/revoke-admin`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Demoted',
                            text: data.message || 'User demoted to agent successfully.',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.error || 'Failed to demote user.'
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to demote user.'
                    });
                });
            });
        });
    });
});
</script>
@endsection
