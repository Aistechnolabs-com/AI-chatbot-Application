@extends('layouts.master')

@section('title', 'Edit Channel')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Edit Channel</h4>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Update Channel Information</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('super-admin.channels.update', $channel) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="alert alert-info">
                            <i class="mdi mdi-information me-2"></i>
                            <strong>Channel Status:</strong>
                            Currently {{ $channel->admins->count() }} admin(s) have access to this channel,
                            affecting {{ $channel->getAccessibleAgents()->count() }} agent(s) total.
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Channel Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                           id="name" name="name" value="{{ old('name', $channel->name) }}"
                                           placeholder="e.g., AIS WhatsApp, AIS HR WhatsApp" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="type" class="form-label">Channel Type <span class="text-danger">*</span></label>
                                    <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                                        <option value="">Select Type</option>
                                        <option value="whatsapp" {{ old('type', $channel->type) == 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                                        <option value="whatsapp_direct" {{ old('type', $channel->type) == 'whatsapp_direct' ? 'selected' : '' }}>WhatsApp Direct (Evolution API)</option>
                                        <option value="WhatsApp - Peri" {{ old('type', $channel->type) == 'WhatsApp - Peri' ? 'selected' : '' }}>WhatsApp - Peri</option>
                                        <option value="email" {{ old('type', $channel->type) == 'email' ? 'selected' : '' }}>Email</option>
                                        <option value="sms" {{ old('type', $channel->type) == 'sms' ? 'selected' : '' }}>SMS</option>
                                        <option value="telegram" {{ old('type', $channel->type) == 'telegram' ? 'selected' : '' }}>Telegram</option>
                                        <option value="facebook" {{ old('type', $channel->type) == 'facebook' ? 'selected' : '' }}>Facebook</option>
                                        <option value="website" {{ old('type', $channel->type) == 'website' ? 'selected' : '' }}>Website</option>
                                    </select>
                                    @error('type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-3" id="periskope_account_container" style="display: {{ old('type', $channel->type) == 'WhatsApp - Peri' ? 'block' : 'none' }};">
                                <div class="mb-3">
                                    <label for="periskope_account_id" class="form-label">Periskope Account</label>
                                    <select class="form-select @error('periskope_account_id') is-invalid @enderror" id="periskope_account_id" name="periskope_account_id">
                                        <option value="">Default (from .env)</option>
                                        @foreach($periskopeAccounts as $account)
                                            <option value="{{ $account->id }}" {{ old('periskope_account_id', $channel->periskope_account_id) == $account->id ? 'selected' : '' }}>
                                                {{ $account->name }} ({{ $account->phone_number }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('periskope_account_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-3" id="short_code_container">
                                <div class="mb-3">
                                    <label for="short_code" class="form-label">Short Code</label>
                                    <input type="text" class="form-control @error('short_code') is-invalid @enderror"
                                           id="short_code" name="short_code" value="{{ old('short_code', $channel->short_code) }}"
                                           placeholder="e.g., WA, TG, EM" maxlength="50">
                                    @error('short_code')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Optional short identifier for this channel</small>
                                </div>
                            </div>
                        </div>



                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      id="description" name="description" rows="3"
                                      placeholder="Brief description of this channel's purpose">{{ old('description', $channel->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="row mb-3 g-3" style="display: flex; align-items: flex-end;">
                            <div class="col-md-6">
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                           {{ old('is_active', $channel->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="is_active">
                                        Active Channel
                                    </label>
                                </div>
                                <div>
                                    <small class="text-muted">Inactive channels will not be available for new conversations.</small>
                                </div>
                            </div>
                            <div class="col-md-6" style="font-size: 0.925em;">
                                <label for="company_id" class="form-label mb-1" style="font-size: 0.95em;">Company Name</label>
                                <select class="form-select @error('company_id') is-invalid @enderror" id="company_id" name="company_id" style="font-size: 0.95em;">
                                    <option value="" style="font-size: 0.93em;">Select a company</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ old('company_id', $channel->company_id) == $company->id ? 'selected' : '' }} style="font-size: 0.93em;">
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('company_id')
                                    <div class="invalid-feedback" style="font-size: 0.92em;">{{ $message }}</div>
                                @enderror
                                <small class="text-muted mt-1 d-block" style="font-size: 0.9em;">Optionally assign this channel to a specific company</small>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="department_id" class="form-label">Department (Legacy)</label>
                                <select class="form-select @error('department_id') is-invalid @enderror" id="department_id" name="department_id">
                                    <option value="">Select Department</option>
                                    <!-- Options will be populated by JavaScript based on selected company -->
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted mt-1 d-block">Legacy single department assignment</small>
                            </div>
                            <div class="col-md-6">
                                <label for="primary_department_id" class="form-label">
                                    Primary Department
                                    <i class="mdi mdi-information-outline text-info" data-bs-toggle="tooltip" title="Used for Lead ID generation when clients are created via this channel"></i>
                                </label>
                                <select class="form-select @error('primary_department_id') is-invalid @enderror" id="primary_department_id" name="primary_department_id">
                                    <option value="">Select Primary Department</option>
                                    <!-- Options will be populated by JavaScript based on selected company -->
                                </select>
                                @error('primary_department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <small class="text-muted mt-1 d-block">
                                    <i class="mdi mdi-key me-1"></i>
                                    Primary department for Lead ID generation (e.g., CR0001, ST0002)
                                </small>
                            </div>
                        </div>


                        <!-- Greeting Message Section -->
                        @php
                            $greetingEnabled = old('greeting_enabled', $channel->configuration['greeting_enabled'] ?? false);
                            $greetingMessage = old('greeting_message', $channel->configuration['greeting_message'] ?? '');
                            // Ensure greeting message is a string, not an array
                            if (is_array($greetingMessage)) {
                                $greetingMessage = '';
                            }
                        @endphp
                        <div class="mb-3">
                            <label class="form-label">Greeting Message Settings</label>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <div class="mb-3">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="greeting_enabled" name="greeting_enabled" value="1"
                                                   {{ $greetingEnabled ? 'checked' : '' }}>
                                            <label class="form-check-label" for="greeting_enabled">
                                                <strong>Enable Greeting Message</strong>
                                            </label>
                                        </div>
                                        <small class="form-text text-muted">When enabled, a greeting message will be sent automatically to new conversations</small>
                                    </div>

                                    <div class="mb-0" id="greetingMessageContainer" style="display: {{ $greetingEnabled ? 'block' : 'none' }};">
                                        <label for="greeting_message" class="form-label">Greeting Message <span class="text-danger">*</span></label>
                                        <textarea class="form-control @error('greeting_message') is-invalid @enderror"
                                                  id="greeting_message" name="greeting_message" rows="4"
                                                  placeholder="Enter the greeting message that will be sent to new conversations...">{{ $greetingMessage }}</textarea>
                                        @error('greeting_message')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        <small class="form-text text-muted">
                                            This message will be sent automatically when a contact sends their first message in a new conversation.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Configuration Section -->
                        <!-- <div class="mb-3">
                            <label class="form-label">Channel Configuration</label>
                            <div class="card bg-light">
                                <div class="card-body">
                                    <div id="configurationFields">
                                        @if($channel->configuration && count($channel->configuration) > 0)
                                            @foreach($channel->configuration as $key => $value)
                                                @php
                                                    // Skip greeting-related keys as they're handled separately
                                                    if (in_array($key, ['greeting_enabled', 'greeting_message'])) {
                                                        continue;
                                                    }
                                                    // Convert value to string for display
                                                    $displayValue = is_array($value) ? json_encode($value) : (is_bool($value) ? ($value ? 'true' : 'false') : $value);
                                                @endphp
                                                <div class="row mb-2 config-row">
                                                    <div class="col-md-4">
                                                        <input type="text" class="form-control" name="configuration[{{ $key }}][key]"
                                                               value="{{ $key }}" placeholder="Configuration Key">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <input type="text" class="form-control" name="configuration[{{ $key }}][value]"
                                                               value="{{ $displayValue }}" placeholder="Configuration Value">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <button type="button" class="btn btn-outline-danger btn-sm remove-config">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="addConfigField">
                                        <i class="mdi mdi-plus me-1"></i> Add Configuration
                                    </button>
                                    <small class="form-text text-muted d-block mt-2">
                                        Add channel-specific configuration parameters (e.g., webhook_url, api_key, etc.)
                                    </small>
                                </div>
                            </div>
                        </div> -->

                        @if($channel->conversations->count() > 0)
                            <div class="alert alert-warning">
                                <i class="mdi mdi-alert me-2"></i>
                                <strong>Warning:</strong> This channel has {{ $channel->conversations->count() }} active conversation(s).
                                Deactivating it may affect ongoing communications.
                            </div>
                        @endif

                        <div class="text-end">
                            <a href="{{ route('super-admin.channels.show', $channel) }}" class="btn btn-secondary me-2">
                                <i class="mdi mdi-arrow-left me-1"></i> Cancel
                            </a>
                            @can('assign channels')
                            <a href="{{ route('super-admin.channels.manage-access', $channel) }}" class="btn btn-info me-2">
                                <i class="mdi mdi-account-key me-1"></i> Manage Access
                            </a>
                            @endcan
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-check me-1"></i> Update Channel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Channel Statistics -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="header-title">Channel Statistics</h5>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h4 class="text-primary">{{ $channel->admins->count() }}</h4>
                            <p class="text-muted mb-0">Admins with Access</p>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-success">{{ $channel->getAccessibleAgents()->count() }}</h4>
                            <p class="text-muted mb-0">Total Agents</p>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-info">{{ $channel->conversations->count() }}</h4>
                            <p class="text-muted mb-0">Conversations</p>
                        </div>
                        <div class="col-md-3">
                            <h4 class="text-warning">{{ $channel->conversations->where('status', 'open')->count() }}</h4>
                            <p class="text-muted mb-0">Active Conversations</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let configIndex = {{ count($channel->configuration ?? []) }};

    // ====== DEPARTMENT FILTERING BASED ON COMPANY ======
    // Store all departments data for filtering
    @php
        $departmentsData = $departments->map(function($dept) {
            return [
                'id' => $dept->id,
                'name' => $dept->department_name,
                'company_id' => $dept->company_id,
                'company_name' => $dept->company->company_name ?? '',
                'lead_id_prefix' => $dept->lead_id_prefix,
            ];
        })->values();
    @endphp
    const allDepartments = @json($departmentsData);

    // Current values (for pre-selection)
    const currentDepartmentId = {{ old('department_id', $channel->department_id) ?: 'null' }};
    const currentPrimaryDepartmentId = {{ old('primary_department_id', $channel->primary_department_id) ?: 'null' }};

    const companySelect = document.getElementById('company_id');
    const departmentSelect = document.getElementById('department_id');
    const primaryDepartmentSelect = document.getElementById('primary_department_id');

    /**
     * Filter and populate department dropdowns based on selected company
     */
    function updateDepartmentDropdowns(selectedCompanyId) {
        // Filter departments by selected company
        let filteredDepartments = allDepartments;
        
        if (selectedCompanyId) {
            filteredDepartments = allDepartments.filter(dept => dept.company_id == selectedCompanyId);
        }

        // Update Legacy Department dropdown
        departmentSelect.innerHTML = '<option value="">Select Department</option>';
        filteredDepartments.forEach(dept => {
            const option = document.createElement('option');
            option.value = dept.id;
            option.textContent = selectedCompanyId 
                ? dept.name 
                : `${dept.name} (${dept.company_name})`;
            
            // Pre-select if matches current value
            if (dept.id == currentDepartmentId) {
                option.selected = true;
            }
            departmentSelect.appendChild(option);
        });

        // Update Primary Department dropdown
        primaryDepartmentSelect.innerHTML = '<option value="">Select Primary Department</option>';
        filteredDepartments.forEach(dept => {
            const option = document.createElement('option');
            option.value = dept.id;
            option.dataset.prefix = dept.lead_id_prefix || '';
            
            let displayText = selectedCompanyId 
                ? dept.name 
                : `${dept.name} (${dept.company_name})`;
            
            if (dept.lead_id_prefix) {
                displayText += ` - Prefix: ${dept.lead_id_prefix}`;
            }
            option.textContent = displayText;
            
            // Pre-select if matches current value
            if (dept.id == currentPrimaryDepartmentId) {
                option.selected = true;
            }
            primaryDepartmentSelect.appendChild(option);
        });

        // Show helper message if no company selected
        if (!selectedCompanyId && filteredDepartments.length > 0) {
            console.log('No company selected - showing all departments');
        } else if (selectedCompanyId && filteredDepartments.length === 0) {
            const noDataOption = document.createElement('option');
            noDataOption.value = '';
            noDataOption.textContent = 'No departments found for this company';
            noDataOption.disabled = true;
            departmentSelect.appendChild(noDataOption);
            primaryDepartmentSelect.appendChild(noDataOption.cloneNode(true));
        }
    }

    // Listen for company selection changes
    companySelect.addEventListener('change', function() {
        updateDepartmentDropdowns(this.value);
    });

    // Initialize on page load with current company selection
    updateDepartmentDropdowns(companySelect.value);

    // ====== END DEPARTMENT FILTERING ======

    // ====== PERISKOPE ACCOUNT TOGGLE ======
    const typeSelect = document.getElementById('type');
    const periskopeAccountContainer = document.getElementById('periskope_account_container');
    const shortCodeContainer = document.getElementById('short_code_container');

    function togglePeriskopeAccount() {
        if (typeSelect.value === 'WhatsApp - Peri') {
            periskopeAccountContainer.style.display = 'block';
            shortCodeContainer.classList.remove('col-md-3');
            shortCodeContainer.classList.add('col-md-3'); // Keep it same for now, but can adjust if needed
        } else {
            periskopeAccountContainer.style.display = 'none';
            document.getElementById('periskope_account_id').value = '';
        }
    }

    typeSelect.addEventListener('change', togglePeriskopeAccount);
    // ====== END PERISKOPE ACCOUNT TOGGLE ======

    // Toggle greeting message textarea visibility
    const greetingEnabledCheckbox = document.getElementById('greeting_enabled');
    const greetingMessageContainer = document.getElementById('greetingMessageContainer');

    if (greetingEnabledCheckbox) {
        greetingEnabledCheckbox.addEventListener('change', function() {
            greetingMessageContainer.style.display = this.checked ? 'block' : 'none';

            // Clear the textarea if disabled
            if (!this.checked) {
                document.getElementById('greeting_message').value = '';
            }
        });
    }

    // Add configuration field
    document.getElementById('addConfigField').addEventListener('click', function() {
        const configFields = document.getElementById('configurationFields');
        const newRow = document.createElement('div');
        newRow.className = 'row mb-2 config-row';
        newRow.innerHTML = `
            <div class="col-md-4">
                <input type="text" class="form-control" name="configuration[${configIndex}][key]"
                       placeholder="Configuration Key">
            </div>
            <div class="col-md-6">
                <input type="text" class="form-control" name="configuration[${configIndex}][value]"
                       placeholder="Configuration Value">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-danger btn-sm remove-config">
                    <i class="mdi mdi-delete"></i>
                </button>
            </div>
        `;
        configFields.appendChild(newRow);
        configIndex++;
    });

    // Remove configuration field
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-config')) {
            e.target.closest('.config-row').remove();
        }
    });
});
</script>
@endsection
