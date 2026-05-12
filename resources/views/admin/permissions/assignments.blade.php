@extends('layouts.master')

@section('title', 'Role Permission Assignments')

@push('css')
<style>
    /* Accordion Styling */
    .permission-accordion .accordion-button {
        padding: 0.875rem 1.25rem;
        font-weight: 600;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border: none;
        transition: all 0.3s ease;
    }
    
    .permission-accordion .accordion-button:not(.collapsed) {
        background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
        color: #1565c0;
        box-shadow: none;
    }
    
    .permission-accordion .accordion-button::after {
        transition: transform 0.3s ease;
    }
    
    .permission-accordion .accordion-body {
        padding: 1rem 1.25rem;
        background: #fff;
    }
    
    /* Permission Item Styling */
    .permission-item {
        padding: 0.625rem 0.875rem;
        border-radius: 8px;
        margin-bottom: 0.5rem;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
    }
    
    .permission-item:hover {
        background: #e3f2fd;
        border-color: #90caf9;
    }
    
    .permission-item.cumulative {
        border-left: 3px solid #2196f3;
    }
    
    .permission-item .form-check-input:checked ~ .form-check-label {
        font-weight: 500;
    }
    
    /* Badge Styling */
    .permission-badge {
        font-size: 0.7rem;
        padding: 0.2rem 0.5rem;
        border-radius: 4px;
        font-weight: 500;
    }
    
    /* Group Icon */
    .group-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        margin-right: 0.75rem;
    }
    
    /* Role Card */
    .role-card {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        border: none;
    }
    
    .role-card .card-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1.25rem;
        border: none;
    }
    
    .role-card.admin-role .card-header {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    }
    
    .role-card.agent-role .card-header {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    
    .role-card.super-admin-role .card-header {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }
    
    /* Cumulative Permission Indicator */
    .cumulative-indicator {
        display: inline-flex;
        align-items: center;
        padding: 0.25rem 0.5rem;
        background: #e3f2fd;
        border-radius: 4px;
        font-size: 0.75rem;
        color: #1565c0;
        margin-left: 0.5rem;
    }
    
    /* Permission Count Badge */
    .permission-count {
        background: rgba(255,255,255,0.2);
        padding: 0.25rem 0.625rem;
        border-radius: 20px;
        font-size: 0.8rem;
    }
    
    /* Mobile Responsive */
    @media (max-width: 768px) {
        .permission-accordion .accordion-button {
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }
        
        .permission-item {
            padding: 0.5rem 0.75rem;
        }
        
        .group-icon {
            width: 28px;
            height: 28px;
            font-size: 1rem;
        }
        
        .role-card .card-header {
            padding: 1rem;
        }
    }
    
    /* Select All Button */
    .select-all-btn {
        padding: 0.375rem 0.75rem;
        font-size: 0.8rem;
        border-radius: 6px;
    }
    
    /* Cumulative Info Box */
    .cumulative-info {
        background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
        border: 1px solid #a5d6a7;
        border-radius: 8px;
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
    }
    
    .cumulative-level {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #1565c0;
        color: white;
        font-size: 0.75rem;
        font-weight: 600;
        margin-right: 0.5rem;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Header Section -->
    <div class="row align-items-center mb-4">
        <div class="col-md-6">
            <h4 class="page-title mb-1">
                <i class="mdi mdi-shield-key me-2"></i>Role Permission Assignments
            </h4>
            <p class="text-muted mb-0">Manage granular permissions for each role in the system</p>
        </div>
        <div class="col-md-6 text-md-end">
            <a href="{{ route('admin.permissions.index') }}" class="btn btn-outline-secondary">
                <i class="mdi mdi-arrow-left me-2"></i>Back to Permissions
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Roles Section -->
    <div class="row g-4">
        @foreach ($roles as $role)
            @php
                $roleClass = match($role->name) {
                    'super_admin' => 'super-admin-role',
                    'admin' => 'admin-role',
                    'agent' => 'agent-role',
                    default => ''
                };
                $isProtected = $role->name === 'super_admin' || ($role->name === 'admin' && !auth()->user()->isSuperAdmin());
            @endphp
            
            <div class="col-12">
                <div class="card role-card {{ $roleClass }}">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-shield-account fs-4 me-2"></i>
                                <div>
                                    <h5 class="mb-0">{{ ucfirst(str_replace('_', ' ', $role->name)) }} Role</h5>
                                    <small class="opacity-75">{{ $role->permissions->count() }} permissions assigned</small>
                                </div>
                            </div>
                            <div>
                                @if ($role->name === 'super_admin')
                                    <span class="badge bg-dark">
                                        <i class="mdi mdi-shield-lock me-1"></i>Full Access (Protected)
                                    </span>
                                @elseif ($role->name === 'admin' && !auth()->user()->isSuperAdmin())
                                    <span class="badge bg-warning text-dark">
                                        <i class="mdi mdi-shield-lock me-1"></i>Super Admin Editable Only
                                    </span>
                                @else
                                    <span class="badge bg-light text-dark">
                                        <i class="mdi mdi-pencil me-1"></i>Editable
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        @if ($role->name === 'super_admin')
                            <div class="alert alert-info border-0 mb-0">
                                <div class="d-flex align-items-center">
                                    <i class="mdi mdi-information fs-4 me-3"></i>
                                    <div>
                                        <h6 class="alert-heading mb-1">Super Admin - Full System Access</h6>
                                        <p class="mb-0">The Super Admin role has unrestricted access to all system features and cannot be modified for security reasons.</p>
                                    </div>
                                </div>
                            </div>
                        @elseif ($isProtected)
                            <div class="alert alert-warning border-0 mb-0">
                                <div class="d-flex align-items-center">
                                    <i class="mdi mdi-shield-lock fs-4 me-3"></i>
                                    <div>
                                        <h6 class="alert-heading mb-1">Admin Role Protection</h6>
                                        <p class="mb-0">Only Super Admins can modify the Admin role permissions.</p>
                                    </div>
                                </div>
                            </div>
                        @else
                            <form action="{{ route('admin.permissions.update-assignments') }}" method="POST" id="form-role-{{ $role->id }}">
                                @csrf
                                <input type="hidden" name="role_id" value="{{ $role->id }}">

                                <!-- Quick Actions -->
                                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-outline-primary btn-sm select-all-btn" 
                                                onclick="selectAllForRole({{ $role->id }})">
                                            <i class="mdi mdi-checkbox-multiple-marked me-1"></i>Select All
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm select-all-btn" 
                                                onclick="deselectAllForRole({{ $role->id }})">
                                            <i class="mdi mdi-checkbox-multiple-blank-outline me-1"></i>Deselect All
                                        </button>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="mdi mdi-content-save me-1"></i>Save Changes
                                    </button>
                                </div>

                                <!-- Permission Groups Accordion -->
                                <div class="accordion permission-accordion" id="accordion-role-{{ $role->id }}">
                                    @foreach ($groupedPermissions as $groupKey => $group)
                                        @if ($group['permissions']->isNotEmpty())
                                            <div class="accordion-item border mb-2 rounded overflow-hidden">
                                                <h2 class="accordion-header">
                                                    <button class="accordion-button collapsed" type="button" 
                                                            data-bs-toggle="collapse" 
                                                            data-bs-target="#collapse-{{ $role->id }}-{{ $groupKey }}"
                                                            aria-expanded="false">
                                                        <div class="d-flex align-items-center flex-grow-1">
                                                            <div class="group-icon bg-primary bg-opacity-10 text-primary">
                                                                <i class="mdi {{ $group['icon'] }}"></i>
                                                            </div>
                                                            <div class="flex-grow-1">
                                                                <span class="me-2">{{ $group['name'] }}</span>
                                                                <span class="badge bg-secondary permission-count">
                                                                    {{ $group['permissions']->count() }}
                                                                </span>
                                                                @if ($group['cumulative'])
                                                                    <span class="cumulative-indicator">
                                                                        <i class="mdi mdi-layers me-1"></i>Cumulative
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </button>
                                                </h2>
                                                <div id="collapse-{{ $role->id }}-{{ $groupKey }}" 
                                                     class="accordion-collapse collapse"
                                                     data-bs-parent="#accordion-role-{{ $role->id }}">
                                                    <div class="accordion-body">
                                                        <!-- Group Description -->
                                                        <p class="text-muted small mb-3">
                                                            <i class="mdi mdi-information-outline me-1"></i>
                                                            {{ $group['description'] }}
                                                        </p>

                                                        @if ($group['cumulative'])
                                                            <!-- Cumulative Permission Info -->
                                                            <div class="cumulative-info mb-3">
                                                                <small class="d-flex align-items-center text-success">
                                                                    <i class="mdi mdi-information me-2"></i>
                                                                    <strong>Cumulative Permissions:</strong> Higher levels include all lower level permissions
                                                                </small>
                                                            </div>
                                                            
                                                            <!-- Cumulative Permissions in Order -->
                                                            @foreach ($group['cumulative_order'] as $index => $permName)
                                                                @php
                                                                    $permission = $group['permissions']->firstWhere('name', $permName);
                                                                @endphp
                                                                @if ($permission)
                                                                    <div class="permission-item cumulative">
                                                                        <div class="form-check d-flex align-items-center">
                                                                            <span class="cumulative-level">{{ $index + 1 }}</span>
                                                                            <input class="form-check-input me-2" 
                                                                                   type="checkbox"
                                                                                   name="permissions[]"
                                                                                   value="{{ $permission->id }}"
                                                                                   id="perm-{{ $role->id }}-{{ $permission->id }}"
                                                                                   data-role="{{ $role->id }}"
                                                                                   data-cumulative="true"
                                                                                   data-level="{{ $index }}"
                                                                                   data-group="{{ $groupKey }}"
                                                                                   @if ($groupKey === 'chat' && $permission->name === 'chat view all') data-chat-view-all="true" @endif
                                                                                   {{ $role->hasPermissionTo($permission) ? 'checked' : '' }}>
                                                                            <label class="form-check-label flex-grow-1" 
                                                                                   for="perm-{{ $role->id }}-{{ $permission->id }}">
                                                                                <strong>{{ \App\Services\PermissionGroupService::formatPermissionName($permission->name) }}</strong>
                                                                                @php $desc = \App\Services\PermissionGroupService::getCumulativeDescription($permission->name); @endphp
                                                                                @if ($desc)
                                                                                    <br><small class="text-muted">{{ $desc }}</small>
                                                                                @endif
                                                                            </label>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                            
                                                            <!-- Non-cumulative permissions in this group -->
                                                            @foreach ($group['permissions'] as $permission)
                                                                @if (!in_array($permission->name, $group['cumulative_order']))
                                                                    <div class="permission-item">
                                                                        <div class="form-check">
                                                                            <input class="form-check-input" 
                                                                                   type="checkbox"
                                                                                   name="permissions[]"
                                                                                   value="{{ $permission->id }}"
                                                                                   id="perm-{{ $role->id }}-{{ $permission->id }}"
                                                                                   data-role="{{ $role->id }}"
                                                                                   @if ($groupKey === 'chat' && $permission->name === 'chat view unassigned') data-chat-view-unassigned="true" @endif
                                                                                   {{ $role->hasPermissionTo($permission) ? 'checked' : '' }}>
                                                                            <label class="form-check-label" 
                                                                                   for="perm-{{ $role->id }}-{{ $permission->id }}">
                                                                                {{ \App\Services\PermissionGroupService::formatPermissionName($permission->name) }}
                                                                            </label>
                                                                            <span class="badge permission-badge bg-{{ \App\Services\PermissionGroupService::getPermissionBadgeColor($permission->name) }} float-end">
                                                                                {{ explode(' ', $permission->name)[0] }}
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            @endforeach
                                                        @else
                                                            <!-- Regular Permissions -->
                                                            <div class="row g-2">
                                                                @foreach ($group['permissions'] as $permission)
                                                                    <div class="col-md-6 col-lg-4">
                                                                        <div class="permission-item">
                                                                            <div class="form-check">
                                                                                <input class="form-check-input" 
                                                                                       type="checkbox"
                                                                                       name="permissions[]"
                                                                                       value="{{ $permission->id }}"
                                                                                       id="perm-{{ $role->id }}-{{ $permission->id }}"
                                                                                       data-role="{{ $role->id }}"
                                                                                       {{ $role->hasPermissionTo($permission) ? 'checked' : '' }}>
                                                                                <label class="form-check-label" 
                                                                                       for="perm-{{ $role->id }}-{{ $permission->id }}">
                                                                                    {{ \App\Services\PermissionGroupService::formatPermissionName($permission->name) }}
                                                                                </label>
                                                                                <span class="badge permission-badge bg-{{ \App\Services\PermissionGroupService::getPermissionBadgeColor($permission->name) }} float-end">
                                                                                    {{ explode(' ', $permission->name)[0] }}
                                                                                </span>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        @endif

                                                        <!-- Group Select All -->
                                                        <div class="mt-3 pt-2 border-top">
                                                            <button type="button" 
                                                                    class="btn btn-outline-primary btn-sm"
                                                                    onclick="selectAllInGroup({{ $role->id }}, '{{ $groupKey }}')">
                                                                <i class="mdi mdi-checkbox-multiple-marked me-1"></i>
                                                                Select All in {{ $group['name'] }}
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>

                                <!-- Submit Button (Bottom) -->
                                <div class="mt-4 d-flex justify-content-end">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="mdi mdi-content-save me-2"></i>Save {{ ucfirst(str_replace('_', ' ', $role->name)) }} Permissions
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Help Section -->
    <div class="mt-5">
        <div class="card border-0 bg-light">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h6 class="mb-2">
                            <i class="mdi mdi-help-circle-outline me-2 text-primary"></i>
                            Permission System Guide
                        </h6>
                        <ul class="text-muted mb-0 small">
                            <li><strong>Cumulative Permissions:</strong> Higher levels automatically include lower level permissions (e.g., "Assignment" includes "Discuss" and "View All")</li>
                            <li><strong>Role-Based:</strong> Permissions are assigned to roles, and users inherit permissions from their assigned role</li>
                            <li><strong>Super Admin:</strong> Has full unrestricted access regardless of permission settings</li>
                        </ul>
                    </div>
                    <div class="col-md-4 text-md-end mt-3 mt-md-0">
                        <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-primary">
                            <i class="mdi mdi-view-list me-2"></i>Manage Roles
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Select all permissions for a role
    function selectAllForRole(roleId) {
        document.querySelectorAll(`#form-role-${roleId} input[type="checkbox"][name="permissions[]"]`).forEach(cb => {
            cb.checked = true;
        });
    }

    // Deselect all permissions for a role
    function deselectAllForRole(roleId) {
        document.querySelectorAll(`#form-role-${roleId} input[type="checkbox"][name="permissions[]"]`).forEach(cb => {
            cb.checked = false;
        });
    }

    // Select all permissions in a specific group
    function selectAllInGroup(roleId, groupKey) {
        const accordion = document.querySelector(`#collapse-${roleId}-${groupKey}`);
        if (accordion) {
            accordion.querySelectorAll('input[type="checkbox"][name="permissions[]"]').forEach(cb => {
                cb.checked = true;
            });
        }
    }

    // Handle cumulative permission logic
    document.addEventListener('DOMContentLoaded', function() {
        // For cumulative permissions, auto-check lower levels when higher is selected
        document.querySelectorAll('input[data-cumulative="true"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const roleId = this.dataset.role;
                const groupKey = this.dataset.group;
                const currentLevel = parseInt(this.dataset.level);
                
                if (this.checked) {
                    // Check all lower levels
                    document.querySelectorAll(`input[data-role="${roleId}"][data-group="${groupKey}"][data-cumulative="true"]`).forEach(cb => {
                        const cbLevel = parseInt(cb.dataset.level);
                        if (cbLevel < currentLevel) {
                            cb.checked = true;
                        }
                    });
                } else {
                    // Uncheck all higher levels
                    document.querySelectorAll(`input[data-role="${roleId}"][data-group="${groupKey}"][data-cumulative="true"]`).forEach(cb => {
                        const cbLevel = parseInt(cb.dataset.level);
                        if (cbLevel > currentLevel) {
                            cb.checked = false;
                        }
                    });
                }
            });
        });

        document.querySelectorAll('input[data-chat-view-unassigned="true"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const roleId = this.dataset.role;
                const chatViewAllCheckbox = document.querySelector(`input[data-role="${roleId}"][data-chat-view-all="true"]`);

                if (this.checked && chatViewAllCheckbox) {
                    chatViewAllCheckbox.checked = true;
                }
            });
        });

        document.querySelectorAll('input[data-chat-view-all="true"]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                if (this.checked) {
                    return;
                }

                const roleId = this.dataset.role;
                const chatViewUnassignedCheckbox = document.querySelector(`input[data-role="${roleId}"][data-chat-view-unassigned="true"]`);

                if (chatViewUnassignedCheckbox) {
                    chatViewUnassignedCheckbox.checked = false;
                }
            });
        });
    });
</script>
@endpush
