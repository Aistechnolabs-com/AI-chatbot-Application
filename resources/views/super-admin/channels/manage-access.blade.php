@extends('layouts.master')

@section('title', 'Manage Channel Access')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Manage Access - {{ $chatwootChannel['name'] ?? $channel->name }}</h4>
            </div>
        </div>
    </div>
    
    <!-- Revoke Blocked Alert - Shows when users have open conversations -->
    @if(session('revoke_blocked') && session('affected_users'))
    <div class="row mb-3">
        <div class="col-12">
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <div class="d-flex align-items-start">
                    <i class="mdi mdi-alert-circle-outline mdi-24px me-3 text-danger"></i>
                    <div class="flex-grow-1">
                        <h5 class="alert-heading mb-2">
                            <i class="mdi mdi-shield-lock-outline me-1"></i>
                            Cannot Revoke Access - Active Conversations Found
                        </h5>
                        <p class="mb-2">
                            The following <strong>{{ session('affected_users')->count() }} user(s)</strong> from 
                            <strong>"{{ session('affected_department')->department_name ?? 'the department' }}"</strong> 
                            have <strong>open (active) conversations</strong> on this channel.
                        </p>
                        <p class="mb-3 text-muted small">
                            <i class="mdi mdi-information-outline me-1"></i>
                            You must <strong>transfer ownership</strong>, <strong>remove as assistant</strong>, or <strong>archive/close</strong> 
                            these conversations before revoking department access.
                        </p>
                        
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0 bg-white">
                                <thead class="table-light">
                                    <tr>
                                        <th>User</th>
                                        <th>Role</th>
                                        <th class="text-center">Owned</th>
                                        <th class="text-center">Assisting</th>
                                        <th class="text-center">Total</th>
                                        <!-- <th>Actions</th> -->
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach(session('affected_users') as $affectedUser)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-xs rounded-circle bg-primary d-flex align-items-center justify-content-center me-2">
                                                    <span class="text-white small">{{ substr($affectedUser->name, 0, 1) }}</span>
                                                </div>
                                                <div>
                                                    <strong>{{ $affectedUser->name }}</strong>
                                                    <br><small class="text-muted">{{ $affectedUser->email }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $affectedUser->hasRole('admin') ? 'primary' : ($affectedUser->hasRole('agent') ? 'info' : 'secondary') }}">
                                                {{ $affectedUser->roles->first()->name ?? 'user' }}
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            @if($affectedUser->owned_conversations_count > 0)
                                                <span class="badge bg-warning text-dark">{{ $affectedUser->owned_conversations_count }}</span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($affectedUser->assisting_conversations_count > 0)
                                                <span class="badge bg-info">{{ $affectedUser->assisting_conversations_count }}</span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <strong class="text-danger">{{ $affectedUser->total_conversations_count }}</strong>
                                        </td>
                                        <!-- <td>
                                            <a href="{{ route('conversations.chat') }}?filter=owned&agent={{ $affectedUser->id }}" 
                                               class="btn btn-xs btn-outline-primary" target="_blank" title="View conversations">
                                                <i class="mdi mdi-eye"></i> View
                                            </a>
                                        </td> -->
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="mt-3 p-2 bg-light rounded">
                            <strong><i class="mdi mdi-lightbulb-on-outline me-1"></i>Resolution Options:</strong>
                            <ul class="mb-0 mt-1 small">
                                <li><strong>Transfer Ownership:</strong> Go to the conversation and transfer it to a user from another department</li>
                                <li><strong>Remove as Assistant:</strong> Remove the user from conversations where they are assisting</li>
                                <li><strong>Archive Conversations:</strong> Archive conversations that are no longer active</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    </div>
    @endif

    <!-- Channel Info -->
    @if(isset($chatwootChannel))
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="card-title mb-1">{{ $chatwootChannel['name'] }}</h5>
                            <p class="text-muted mb-0">
                                <span class="badge bg-info me-2">{{ $chatwootChannel['channel_type'] ?? 'Unknown' }}</span>
                                {{ $chatwootChannel['description'] ?? 'Chatwoot channel for ' . $chatwootChannel['channel_type'] . ' communications' }}
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="d-flex justify-content-end gap-3">
                                <div class="text-center">
                                    <h4 class="text-primary mb-0">{{ $chatwootChannel['conversation_count'] ?? 0 }}</h4>
                                    <small class="text-muted">Conversations</small>
                                </div>
                                <div class="text-center">
                                    <h4 class="text-success mb-0">{{ $channel->departments->count() }}</h4>
                                    <small class="text-muted">Departments</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        <!-- Current Department Access -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Current Access ({{ $channel->departments->count() }} Departments)</h4>
                </div>
                <div class="card-body">
                    @if($channel->departments->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-centered mb-0">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Company</th>
                                        <th>Assigned</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($channel->departments as $department)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="flex-shrink-0">
                                                    <div class="avatar-sm rounded-circle bg-primary d-flex align-items-center justify-content-center">
                                                        <span class="text-white">{{ substr($department->department_name, 0, 1) }}</span>
                                                    </div>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <h6 class="mb-0">{{ $department->department_name }}</h6>
                                                    @if($department->users_count ?? $department->users->count() > 0)
                                                        <small class="text-muted">{{ $department->users_count ?? $department->users->count() }} user(s)</small>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary">{{ $department->company->company_name ?? 'N/A' }}</span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                {{ $department->pivot->assigned_at ? \Carbon\Carbon::parse($department->pivot->assigned_at)->format('M d, Y') : 'N/A' }}
                                                @if($department->pivot->assigned_by)
                                                    <br>by {{ App\Models\User::find($department->pivot->assigned_by)->name ?? 'N/A' }}
                                                @endif
                                            </small>
                                        </td>
                                        <td>
                                            @can('assign channels')
                                            <form action="{{ route('super-admin.channels.revoke-access', $channel) }}" method="POST" class="d-inline revoke-access-form"
                                                  data-department="{{ $department->department_name }}"
                                                  data-users-count="{{ $department->users_count ?? $department->users->count() }}">
                                                @csrf
                                                <input type="hidden" name="department_id" value="{{ $department->id }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="mdi mdi-close-circle"></i> Revoke
                                                </button>
                                            </form>
                                            @endcan
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="mdi mdi-office-building-outline mdi-48px text-muted"></i>
                            <h6 class="mt-2 text-muted">No Departments Have Access</h6>
                            <p class="text-muted">Grant access to departments so their users can be assigned to this channel.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Users with Explicit Access -->
            @if($usersWithAccess->count() > 0)
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="header-title">Users with Channel Access ({{ $usersWithAccess->count() }})</h5>
                </div>
                <div class="card-body">
                    <div class="max-height-200 overflow-auto">
                        @foreach($usersWithAccess as $user)
                            <div class="d-flex align-items-center mb-2 p-2 border rounded">
                                <div class="flex-shrink-0">
                                    <div class="avatar-xs rounded-circle bg-{{ $user->hasRole('admin') ? 'primary' : 'info' }} d-flex align-items-center justify-content-center">
                                        <span class="text-white small">{{ substr($user->name, 0, 1) }}</span>
                                    </div>
                                </div>
                                <div class="flex-grow-1 ms-2">
                                    <strong>{{ $user->name }}</strong>
                                    <span class="badge bg-{{ $user->hasRole('admin') ? 'primary' : 'info' }} ms-1">{{ $user->roles->first()->name ?? 'user' }}</span>
                                    <br><small class="text-muted">{{ $user->email }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Grant Access -->
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Grant Department Access</h4>
                </div>
                <div class="card-body">
                    @php
                        $departmentsWithoutAccess = $availableDepartments->filter(function($dept) use ($channel) {
                            return !$channel->departments->contains('id', $dept->id);
                        });
                    @endphp

                    @can('assign channels')
                    @if($departmentsWithoutAccess->count() > 0)
                        <form action="{{ route('super-admin.channels.grant-access', $channel) }}" method="POST" id="grantAccessForm">
                            @csrf

                            <div class="mb-3">
                                <label class="form-label fw-bold">Select Departments to Grant Access</label>
                                <p class="text-muted small mb-3">Choose one or more departments that should have access to this channel.</p>

                                <div class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                                    @foreach($departmentsWithoutAccess as $department)
                                        <div class="form-check mb-2 px-4 py-2 border rounded hover-bg-light" style="cursor: pointer;">
                                            <input class="form-check-input" type="checkbox" name="department_ids[]"
                                                   value="{{ $department->id }}" id="department_{{ $department->id }}"
                                                   style="transform: scale(1.2);">
                                            <label class="form-check-label w-100 ms-2" for="department_{{ $department->id }}" style="cursor: pointer;">
                                                <div class="d-flex align-items-center">
                                                    <div class="flex-shrink-0">
                                                        <div class="avatar-md rounded-circle bg-success d-flex align-items-center justify-content-center">
                                                            <span class="text-white fw-bold">{{ substr($department->department_name, 0, 1) }}</span>
                                                        </div>
                                                    </div>
                                                    <div class="flex-grow-1 ms-3">
                                                        <h6 class="mb-1 fw-bold">{{ $department->department_name }}</h6>
                                                        <p class="text-muted mb-1 small">
                                                            <i class="mdi mdi-office-building me-1"></i>{{ $department->company->company_name ?? 'No Company' }}
                                                        </p>
                                                        @if($department->users->count() > 0)
                                                            <span class="badge bg-info">{{ $department->users->count() }} user(s)</span>
                                                        @else
                                                            <small class="text-muted">No users in department</small>
                                                        @endif
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div class="alert alert-info">
                                <i class="mdi mdi-information me-2"></i>
                                <strong>Note:</strong> When you grant access to a department, users from that department can then be individually
                                assigned to this channel.
                            </div>

                            <div class="d-flex justify-content-md-between align-items-center gap-2 flex-wrap">
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectAllDepartments()">
                                        <i class="mdi mdi-check-all me-1"></i> Select All
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm ms-2" onclick="deselectAllDepartments()">
                                        <i class="mdi mdi-close me-1"></i> Deselect All
                                    </button>
                                </div>
                                <button type="submit" class="btn btn-success btn-sm">
                                    <i class="mdi mdi-plus-circle me-1"></i> Grant Access to Selected Departments
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="text-center py-4">
                            <i class="mdi mdi-check-circle mdi-48px text-success"></i>
                            <h6 class="mt-2 text-muted">All Departments Have Access</h6>
                            <p class="text-muted">All available departments already have access to this channel.</p>
                        </div>
                    @endif
                    @else
                        <div class="text-center py-4">
                            <i class="mdi mdi-lock-outline mdi-48px text-muted"></i>
                            <h6 class="mt-2 text-muted">Access Management Not Available</h6>
                            <p class="text-muted">You do not have permission to manage channel access.</p>
                        </div>
                    @endcan
                </div>
            </div>

            <!-- Access Impact Summary -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="header-title">Access Summary</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <h4 class="text-primary">{{ $channel->departments->count() }}</h4>
                            <p class="text-muted mb-0 small">Departments</p>
                        </div>
                        <div class="col-4">
                            <h4 class="text-success">{{ $usersWithAccess->count() }}</h4>
                            <p class="text-muted mb-0 small">Users Assigned</p>
                        </div>
                        <div class="col-4">
                            <h4 class="text-info">{{ $chatwootChannel['conversation_count'] ?? $channel->conversations()->count() }}</h4>
                            <p class="text-muted mb-0 small">Conversations</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Back Navigation -->
    <div class="row mt-3">
        <div class="col-12">
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="{{ route('super-admin.channels.index') }}" class="btn btn-secondary me-2">
                    <i class="mdi mdi-arrow-left me-1"></i> Back to Channels
                </a>
                <a href="{{ route('super-admin.channels.index') }}" class="btn btn-outline-secondary">
                    <i class="mdi mdi-view-list me-1"></i> All Channels
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.max-height-300 {
    max-height: 300px;
}
.max-height-200 {
    max-height: 200px;
}
.max-height-150 {
    max-height: 150px;
}
.avatar-sm {
    width: 40px;
    height: 40px;
}
.avatar-xs {
    width: 28px;
    height: 28px;
}
.avatar-md {
    width: 45px;
    height: 45px;
}
.hover-bg-light:hover {
    background-color: #f8f9fa !important;
}
.form-check:hover {
    background-color: #f8f9fa;
    transition: background-color 0.2s ease;
}
.btn-xs {
    padding: 0.2rem 0.5rem;
    font-size: 0.75rem;
    line-height: 1.3;
}
.alert-danger .table {
    border-color: #f5c6cb;
}
.alert-danger .table thead {
    background-color: #f8d7da;
}
</style>

<script>
function selectAllDepartments() {
    const checkboxes = document.querySelectorAll('input[name="department_ids[]"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = true;
    });
}

function deselectAllDepartments() {
    const checkboxes = document.querySelectorAll('input[name="department_ids[]"]');
    checkboxes.forEach(checkbox => {
        checkbox.checked = false;
    });
}

// Add click handler to form-check divs to make them more clickable
document.addEventListener('DOMContentLoaded', function() {
    const formChecks = document.querySelectorAll('.form-check');
    formChecks.forEach(formCheck => {
        formCheck.addEventListener('click', function(e) {
            if (e.target.type !== 'checkbox' && e.target.tagName !== 'LABEL') {
                const checkbox = this.querySelector('input[type="checkbox"]');
                if (checkbox) {
                    checkbox.checked = !checkbox.checked;
                }
            }
        });
    });
    
    // Handle revoke access form submissions with confirmation
    const revokeForms = document.querySelectorAll('.revoke-access-form');
    revokeForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const departmentName = this.dataset.department;
            const usersCount = this.dataset.usersCount;
            
            let message = `Are you sure you want to revoke access for "${departmentName}" department?\n\n`;
            message += `This department has ${usersCount} user(s).\n\n`;
            message += `⚠️ NOTE: If any users from this department have OPEN conversations on this channel, the revocation will be blocked.\n\n`;
            message += `Click OK to proceed with the check.`;
            
            if (!confirm(message)) {
                e.preventDefault();
                return false;
            }
        });
    });
});
</script>
@endsection
