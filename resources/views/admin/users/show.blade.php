@extends('layouts.master')

@section('title', 'User Details')

@section('content')

    <!-- Header Section -->
    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h4 class="card-title mb-1">User Details</h4>
            <p class="text-muted mb-0">View user information and activity</p>
        </div>
        <div class="col-md-6 mb-3">
            <div class="d-flex gap-2 justify-content-md-end flex-wrap ">
                @can('edit users')
                <a href="{{ route('crm.users.edit', $user) }}" class="btn btn-gradient-primary ">
                    <i class="mdi mdi-pencil me-2"></i> Edit User
                </a>
                @endcan
                <a href="{{ route('crm.users.index') }}" class="btn btn-secondary">
                    <i class="mdi mdi-arrow-left me-2"></i> Back to Users
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    

                    <div class="row">
                        <!-- User Profile Card -->
                        <div class="col-md-4">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <div class="mb-3">
                                        <div class="avatar-lg mx-auto mb-3">
                                            <div class="avatar-title bg-primary rounded-circle">
                                                <i class="mdi mdi-account text-white fs-1"></i>
                                            </div>
                                        </div>
                                        <h4 class="mb-1">{{ $user->name }}</h4>
                                        <p class="text-muted mb-2">{{ $user->username }}</p>

                                        <!-- Role Badge -->
                                        @php
                                            $userRole = $user->roles->first();
                                        @endphp
                                        @if($user->hasRole('super_admin'))
                                            <span class="badge bg-primary fs-6 mb-2">
                                                <i class="mdi mdi-crown me-1"></i>Super Admin
                                            </span>
                                        @elseif($user->hasRole('admin'))
                                            <span class="badge bg-danger fs-6 mb-2">
                                                <i class="mdi mdi-shield-account me-1"></i>Admin
                                            </span>
                                        @elseif($user->hasRole('agent'))
                                            <span class="badge bg-success fs-6 mb-2">
                                                <i class="mdi mdi-account me-1"></i>Agent
                                            </span>
                                        @elseif($userRole)
                                            <span class="badge bg-info fs-6 mb-2">
                                                <i class="mdi mdi-tag-account me-1"></i>{{ ucwords(str_replace('_', ' ', $userRole->name)) }}
                                            </span>
                                        @else
                                            <span class="badge bg-warning fs-6 mb-2">
                                                <i class="mdi mdi-help-circle me-1"></i>No Role
                                            </span>
                                        @endif

                                        <!-- Status Badge -->
                                        @if($user->status == 'active')
                                            <span class="badge bg-success fs-6">
                                                <i class="mdi mdi-check-circle me-1"></i>Active
                                            </span>
                                        @else
                                            <span class="badge bg-warning fs-6">
                                                <i class="mdi mdi-clock me-1"></i>Inactive
                                            </span>
                                        @endif
                                    </div>

                                    <hr>

                                    <!-- Contact Information -->
                                    <div class="text-start">
                                        <h6 class="mb-3">Contact Information</h6>
                                        <div class="mb-2">
                                            <i class="mdi mdi-email me-2 text-primary"></i>
                                            <span>{{ $user->email }}</span>
                                        </div>
                                        @if($user->phone)
                                        <div class="mb-2">
                                            <i class="mdi mdi-phone me-2 text-success"></i>
                                            <span>{{ $user->phone }}</span>
                                        </div>
                                        @endif
                                    </div>

                                    <hr>

                                    <!-- Account Information -->
                                    <div class="text-start">
                                        <h6 class="mb-3">Account Information</h6>
                                        <div class="mb-2">
                                            <strong>Created:</strong><br>
                                            <small class="text-muted">{{ $user->created_at->format('M d, Y H:i') }}</small>
                                        </div>
                                        @if($user->last_login_at)
                                        <div class="mb-2">
                                            <strong>Last Login:</strong><br>
                                            <small class="text-muted">{{ $user->last_login_at->format('M d, Y H:i') }}</small>
                                        </div>
                                        @else
                                        <div class="mb-2">
                                            <strong>Last Login:</strong><br>
                                            <small class="text-muted">Never logged in</small>
                                        </div>
                                        @endif
                                        <div class="mb-2">
                                            <strong>Updated:</strong><br>
                                            <small class="text-muted">{{ $user->updated_at->format('M d, Y H:i') }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- User Details and Actions -->
                        <div class="col-md-8">
                            <!-- User Permissions -->
                            <div class="card border-0 mb-4">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="mdi mdi-shield-key me-2 text-info"></i>
                                        User Permissions
                                    </h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6 class="mb-3">Direct Permissions</h6>
                                            @if($user->permissions->count() > 0)
                                                <div class="d-flex flex-wrap gap-1">
                                                    @foreach($user->permissions as $permission)
                                                        <span class="badge bg-info">
                                                            <i class="mdi mdi-key me-1"></i>{{ $permission->name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-muted">No direct permissions assigned</p>
                                            @endif
                                        </div>
                                        <div class="col-md-6">
                                            <h6 class="mb-3">Role Permissions</h6>
                                            @if($user->roles->count() > 0)
                                                @foreach($user->roles as $role)
                                                    <div class="mb-2">
                                                        <strong>{{ $role->name }}:</strong>
                                                        @if($role->permissions->count() > 0)
                                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                                @foreach($role->permissions as $permission)
                                                                    <span class="badge bg-secondary">
                                                                        <i class="mdi mdi-shield me-1"></i>{{ $permission->name }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <small class="text-muted">No permissions</small>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            @else
                                                <p class="text-muted">No roles assigned</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Current Access Summary -->
                            @if(!$user->hasRole('super_admin'))
                            <div class="card border-0 mb-4">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="mdi mdi-folder-account me-2 text-primary"></i>
                                        Current Access Summary
                                    </h5>
                                    
                                    <div class="row">
                                        <!-- Companies -->
                                        <div class="col-md-4 mb-3">
                                            <div class="border rounded p-3 h-100">
                                                <h6 class="mb-3">
                                                    <i class="mdi mdi-office-building me-2 text-info"></i>
                                                    Companies
                                                    <span class="badge bg-info ms-2">{{ $user->companies->count() }}</span>
                                                </h6>
                                                @if($user->companies->count() > 0)
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($user->companies as $company)
                                                            <span class="badge bg-light text-dark border">
                                                                <i class="mdi mdi-domain me-1"></i>{{ $company->company_name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-muted mb-0 small">No companies assigned</p>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Departments -->
                                        <div class="col-md-4 mb-3">
                                            <div class="border rounded p-3 h-100">
                                                <h6 class="mb-3">
                                                    <i class="mdi mdi-account-group me-2 text-success"></i>
                                                    Departments
                                                    <span class="badge bg-success ms-2">{{ $user->departments->count() }}</span>
                                                </h6>
                                                @if($user->departments->count() > 0)
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($user->departments as $department)
                                                            <span class="badge bg-light text-dark border" title="{{ $department->company->company_name ?? 'N/A' }}">
                                                                <i class="mdi mdi-folder me-1"></i>{{ $department->department_name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-muted mb-0 small">No departments assigned</p>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Channels -->
                                        <div class="col-md-4 mb-3">
                                            <div class="border rounded p-3 h-100">
                                                <h6 class="mb-3">
                                                    <i class="mdi mdi-message-text me-2 text-warning"></i>
                                                    Channels
                                                    <span class="badge bg-warning text-dark ms-2">{{ $user->channels->count() }}</span>
                                                </h6>
                                                @if($user->channels->count() > 0)
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($user->channels as $channel)
                                                            <span class="badge bg-light text-dark border">
                                                                @if($channel->type === 'whatsapp')
                                                                    <i class="mdi mdi-whatsapp me-1 text-success"></i>
                                                                @elseif($channel->type === 'facebook')
                                                                    <i class="mdi mdi-facebook me-1 text-primary"></i>
                                                                @elseif($channel->type === 'instagram')
                                                                    <i class="mdi mdi-instagram me-1 text-danger"></i>
                                                                @elseif($channel->type === 'telegram')
                                                                    <i class="mdi mdi-telegram me-1 text-info"></i>
                                                                @elseif($channel->type === 'webchat')
                                                                    <i class="mdi mdi-chat me-1 text-secondary"></i>
                                                                @else
                                                                    <i class="mdi mdi-chat-processing me-1"></i>
                                                                @endif
                                                                {{ $channel->name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-muted mb-0 small">No channels assigned</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    @if($user->companies->count() === 0 && $user->departments->count() === 0 && $user->channels->count() === 0)
                                        <div class="alert alert-warning mb-0 mt-2">
                                            <i class="mdi mdi-alert me-2"></i>
                                            This user has no access configuration. They may not be able to access certain features.
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @endif

                            <!-- Quick Actions -->
                            <div class="card border-0 mb-4">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                        Quick Actions
                                    </h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="d-grid gap-2">
                                                @can('edit users')
                                                <a href="{{ route('crm.users.edit', $user) }}" class="btn btn-outline-primary">
                                                    <i class="mdi mdi-account-edit me-2"></i> Edit User
                                                </a>
                                                @endcan
                                                @can('edit users')
                                                <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#setPasswordModal">
                                                    <i class="mdi mdi-key-change me-2"></i> Set Password
                                                </button>
                                                @endcan
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="d-grid gap-2">
                                                @if($user->status == 'active')
                                                <form action="{{ route('crm.users.toggle-status', $user) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-outline-warning w-100">
                                                        <i class="mdi mdi-pause me-2"></i> Deactivate User
                                                    </button>
                                                </form>
                                                @else
                                                <form action="{{ route('crm.users.toggle-status', $user) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-outline-success w-100">
                                                        <i class="mdi mdi-play me-2"></i> Activate User
                                                    </button>
                                                </form>
                                                @endif
                                                @can('delete users')
                                                <form action="{{ route('crm.users.destroy', $user) }}" method="POST"
                                                    onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger w-100">
                                                        <i class="mdi mdi-delete me-2"></i> Delete User
                                                    </button>
                                                </form>
                                                @endcan
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- User Activity (Placeholder) -->
                            <div class="card border-0">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="mdi mdi-chart-line me-2 text-success"></i>
                                        Recent Activity
                                    </h5>
                                    <div class="text-center py-4">
                                        <i class="mdi mdi-chart-line fs-1 text-muted mb-3"></i>
                                        <h6 class="text-muted">No recent activity</h6>
                                        <p class="text-muted mb-0">User activity tracking will be available soon.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Set Password Modal -->
    @can('edit users')
    <div class="modal fade" id="setPasswordModal" tabindex="-1" aria-labelledby="setPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="setPasswordModalLabel">
                        <i class="mdi mdi-key me-2"></i> Set New Password
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('crm.users.set-password', $user) }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="modal_password" class="form-label">New Password <span class="text-danger">*</span></label>
                            <input type="password" id="modal_password" name="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="modal_password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" id="modal_password_confirmation" name="password_confirmation" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning">
                            <i class="mdi mdi-key-change me-2"></i> Set Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endcan
@endsection

@push('scripts')
    <script>
        // Password confirmation validation
        document.getElementById('modal_password_confirmation').addEventListener('input', function() {
            const password = document.getElementById('modal_password').value;
            const confirmation = this.value;

            if (password !== confirmation) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
@endpush
