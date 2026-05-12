@extends('layouts.master')

@section('title', 'Edit Role')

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
        background: rgba(108, 117, 125, 0.2);
        padding: 0.25rem 0.625rem;
        border-radius: 20px;
        font-size: 0.8rem;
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

    /* Role Header */
    .role-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 12px 12px 0 0;
        padding: 1.25rem;
    }

    /* Module-wise Permission Table */
    .permission-table th,
    .permission-table td {
        vertical-align: middle;
        padding: 0.5rem 0.75rem;
    }

    .permission-table thead th {
        font-size: 0.75rem;
        letter-spacing: 0.02em;
        text-transform: uppercase;
        color: #6c757d;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    .permission-table .form-check {
        margin: 0;
        display: flex;
        justify-content: center;
    }

    .permission-table .module-name {
        font-weight: 600;
        color: #343a40;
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
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Header Section -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="page-title mb-1">
                        <i class="mdi mdi-shield-edit me-2"></i>Edit Role
                    </h4>
                    <p class="text-muted mb-0">Modify role settings and permissions</p>
                </div>
                <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                    <i class="mdi mdi-arrow-left me-2"></i>Back to Roles
                </a>
            </div>

            <!-- Error Messages -->
            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-alert-circle fs-4 me-3"></i>
                        <div>
                            <h6 class="alert-heading mb-1">Please fix the following errors:</h6>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form action="{{ route('admin.roles.update', $role) }}" method="POST" id="edit-role-form">
                @csrf
                @method('PUT')

                <!-- Role Information Card -->
                <div class="card border-0 shadow-sm mb-4 overflow-hidden">
                    <div class="role-header">
                        <div class="d-flex align-items-center">
                            <i class="mdi mdi-shield-account fs-3 me-3"></i>
                            <div>
                                <h5 class="mb-0">{{ ucfirst(str_replace('_', ' ', $role->name)) }}</h5>
                                <small class="opacity-75">{{ $role->permissions->count() }} permissions assigned</small>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label fw-bold">
                                        Role Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                        id="name" name="name" value="{{ old('name', $role->name) }}"
                                        placeholder="Enter role name" required
                                        {{ in_array($role->name, ['super_admin', 'admin', 'agent']) ? 'readonly' : '' }}>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    @if(in_array($role->name, ['super_admin', 'admin', 'agent']))
                                        <small class="form-text text-muted">
                                            <i class="mdi mdi-lock me-1"></i>System role name cannot be changed
                                        </small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Permissions Card -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="card-title mb-0">
                                <i class="mdi mdi-shield-key me-2 text-primary"></i>
                                Role Permissions
                            </h6>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="selectAllPermissions()">
                                    <i class="mdi mdi-checkbox-multiple-marked me-1"></i>Select All
                                </button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="deselectAllPermissions()">
                                    <i class="mdi mdi-checkbox-multiple-blank-outline me-1"></i>Deselect All
                                </button>
                            </div>
                        </div>
                        <p class="text-muted mb-4">Select the permissions that this role should have:</p>

                        <!-- Permission Groups Accordion -->
                        <div class="accordion permission-accordion" id="permissionsAccordion">
                            @foreach ($groupedPermissions as $groupKey => $group)
                                @if ($group['permissions']->isNotEmpty())
                                    <div class="accordion-item border mb-2 rounded overflow-hidden">
                                        <h2 class="accordion-header">
                                            <button class="accordion-button collapsed" type="button"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#collapse-{{ $groupKey }}"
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
                                                        @if ($group['cumulative'] || $groupKey === 'crm')
                                                            <span class="cumulative-indicator">
                                                                <i class="mdi mdi-layers me-1"></i>Cumulative
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </button>
                                        </h2>
                                        <div id="collapse-{{ $groupKey }}"
                                             class="accordion-collapse collapse"
                                             data-bs-parent="#permissionsAccordion">
                                            <div class="accordion-body">
                                                <!-- Group Description -->
                                                <p class="text-muted small mb-3">
                                                    <i class="mdi mdi-information-outline me-1"></i>
                                                    {{ $group['description'] }}
                                                </p>

                                                @if ($group['cumulative'] || $groupKey === 'crm')
                                                    <!-- Cumulative Permission Info -->
                                                    <div class="cumulative-info mb-3">
                                                        <small class="d-flex align-items-center text-success">
                                                            <i class="mdi mdi-information me-2"></i>
                                                            <strong>Cumulative Permissions:</strong>&nbsp;Higher levels include all lower level permissions
                                                        </small>
                                                    </div>
                                                @endif

                                                @if ($group['cumulative'])
                                                    <!-- Cumulative Permission Info -->
                                                    @if ($groupKey === 'chat')
                                                    <!-- Route Access Info for Chat -->
                                                    <div class="alert alert-info py-2 px-3 mb-3" style="font-size: 0.85rem;">
                                                        <i class="mdi mdi-key-variant me-1"></i>
                                                        <strong>Route Access:</strong> Any chat permission automatically grants access to the Conversations page. No separate permission needed.
                                                    </div>
                                                    @endif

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
                                                                           id="perm-{{ $permission->id }}"
                                                                           data-cumulative="true"
                                                                           data-level="{{ $index }}"
                                                                           data-group="{{ $groupKey }}"
                                                                           @if ($groupKey === 'chat' && $permission->name === 'chat view all') data-chat-view-all="true" @endif
                                                                           {{ in_array($permission->id, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
                                                                    <label class="form-check-label flex-grow-1"
                                                                           for="perm-{{ $permission->id }}">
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
                                                                           id="perm-{{ $permission->id }}"
                                                                           @if ($groupKey === 'chat' && $permission->name === 'chat view unassigned') data-chat-view-unassigned="true" @endif
                                                                           {{ in_array($permission->id, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
                                                                    <label class="form-check-label"
                                                                           for="perm-{{ $permission->id }}">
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
                                                    @if ($groupKey === 'crm')
                                                        @php
                                                            $crmActions = ['view', 'create', 'edit', 'delete', 'manage'];
                                                            $crmModules = [];
                                                            foreach ($group['permissions'] as $permission) {
                                                                $parts = explode(' ', $permission->name);
                                                                $action = strtolower(array_shift($parts) ?? '');
                                                                $module = trim(implode(' ', $parts));
                                                                $module = preg_replace('/^crm\s+/i', '', $module);
                                                                $moduleKey = $module !== '' ? $module : $permission->name;
                                                                $crmModules[$moduleKey][$action] = $permission;
                                                            }
                                                            ksort($crmModules);
                                                        @endphp

                                                        @foreach ($crmModules as $moduleName => $actions)
                                                            <div class="mb-3">
                                                                <div class="fw-bold mb-2">{{ ucwords($moduleName) }}</div>
                                                                @foreach ($crmActions as $index => $action)
                                                                    @if (isset($actions[$action]))
                                                                        @php
                                                                            $actionLabel = ucfirst($action) . ' ' . ucwords($moduleName);
                                                                            $crmDescriptions = [
                                                                                'view' => 'Can view list and details',
                                                                                'create' => 'Includes View + Can create new records',
                                                                                'edit' => 'Includes Create + Can edit existing records',
                                                                                'delete' => 'Includes Edit + Can delete records',
                                                                                'manage' => 'Includes all actions + Can manage module settings',
                                                                            ];
                                                                        @endphp
                                                                        <div class="permission-item cumulative">
                                                                            <div class="form-check d-flex align-items-center">
                                                                                <span class="cumulative-level">{{ $index + 1 }}</span>
                                                                                <input class="form-check-input me-2"
                                                                                       type="checkbox"
                                                                                       name="permissions[]"
                                                                                       value="{{ $actions[$action]->id }}"
                                                                                       id="perm-{{ $actions[$action]->id }}"
                                                                                       data-crm-module="{{ $moduleName }}"
                                                                                       data-crm-level="{{ $index }}"
                                                                                       {{ in_array($actions[$action]->id, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
                                                                                <label class="form-check-label flex-grow-1"
                                                                                       for="perm-{{ $actions[$action]->id }}">
                                                                                    <strong>{{ $actionLabel }}</strong>
                                                                                    @if (!empty($crmDescriptions[$action]))
                                                                                        <br><small class="text-muted">{{ $crmDescriptions[$action] }}</small>
                                                                                    @endif
                                                                                </label>
                                                                            </div>
                                                                        </div>
                                                                    @endif
                                                                @endforeach
                                                            </div>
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
                                                                                   id="perm-{{ $permission->id }}"
                                                                                   {{ in_array($permission->id, old('permissions', $rolePermissions)) ? 'checked' : '' }}>
                                                                            <label class="form-check-label"
                                                                                   for="perm-{{ $permission->id }}">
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
                                                @endif

                                                <!-- Group Select All -->
                                                <div class="mt-3 pt-2 border-top">
                                                    <button type="button"
                                                            class="btn btn-outline-primary btn-sm"
                                                            onclick="selectAllInGroup('{{ $groupKey }}')">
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
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">
                        <i class="mdi mdi-close me-2"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="mdi mdi-content-save me-2"></i>Update Role
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Select all permissions
    function selectAllPermissions() {
        document.querySelectorAll('input[name="permissions[]"]').forEach(cb => {
            cb.checked = true;
        });
    }

    // Deselect all permissions
    function deselectAllPermissions() {
        document.querySelectorAll('input[name="permissions[]"]').forEach(cb => {
            cb.checked = false;
        });
    }

    // Select all permissions in a specific group
    function selectAllInGroup(groupKey) {
        const accordion = document.querySelector(`#collapse-${groupKey}`);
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
                const groupKey = this.dataset.group;
                const currentLevel = parseInt(this.dataset.level);

                if (this.checked) {
                    // Check all lower levels
                    document.querySelectorAll(`input[data-group="${groupKey}"][data-cumulative="true"]`).forEach(cb => {
                        const cbLevel = parseInt(cb.dataset.level);
                        if (cbLevel < currentLevel) {
                            cb.checked = true;
                        }
                    });
                } else {
                    // Uncheck all higher levels
                    document.querySelectorAll(`input[data-group="${groupKey}"][data-cumulative="true"]`).forEach(cb => {
                        const cbLevel = parseInt(cb.dataset.level);
                        if (cbLevel > currentLevel) {
                            cb.checked = false;
                        }
                    });
                }
            });
        });

        const chatViewAllCheckbox = document.querySelector('input[data-chat-view-all="true"]');
        const chatViewUnassignedCheckbox = document.querySelector('input[data-chat-view-unassigned="true"]');

        if (chatViewAllCheckbox && chatViewUnassignedCheckbox) {
            chatViewUnassignedCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    chatViewAllCheckbox.checked = true;
                }
            });

            chatViewAllCheckbox.addEventListener('change', function() {
                if (!this.checked) {
                    chatViewUnassignedCheckbox.checked = false;
                }
            });
        }

        // CRM module-wise cumulative behavior (view -> create -> edit -> delete -> manage)
        document.querySelectorAll('input[data-crm-module]').forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const moduleKey = this.dataset.crmModule;
                const currentLevel = parseInt(this.dataset.crmLevel);
                const moduleCheckboxes = Array.from(
                    document.querySelectorAll(`input[data-crm-module="${moduleKey}"]`)
                );

                if (this.checked) {
                    moduleCheckboxes.forEach(cb => {
                        const cbLevel = parseInt(cb.dataset.crmLevel);
                        if (cbLevel < currentLevel) {
                            cb.checked = true;
                        }
                    });
                } else {
                    moduleCheckboxes.forEach(cb => {
                        const cbLevel = parseInt(cb.dataset.crmLevel);
                        if (cbLevel > currentLevel) {
                            cb.checked = false;
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
