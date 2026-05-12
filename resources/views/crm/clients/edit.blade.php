@extends('layouts.master')

@section('title', 'Edit Client')

@section('content')
    <div class="row">
        <div class="col-12">
            <h3 class="page-title">
                <span class="page-title-icon bg-gradient-primary text-white me-2">
                    <i class="mdi mdi-account-edit"></i>
                </span> Edit Client: {{ $client->first_name }} {{ $client->last_name }}
            </h3>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Client Information</h4>

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('crm.clients.update', $client->id) }}">
                        @csrf
                        @method('PUT')

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="first_name">First Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="first_name" name="first_name"
                                        value="{{ old('first_name', $client->first_name) }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="last_name">Last Name</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name"
                                        value="{{ old('last_name', $client->last_name) }}">
                                </div>
                            </div>
                        </div>

                        {{-- <div class="form-group">
                            <label for="name">Display Name</label>
                            <input type="text" class="form-control" id="name" name="name"
                                value="{{ old('name', $client->name) }}"
                                placeholder="Leave empty to auto-generate from first/last name">
                        </div> --}}

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="email">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email"
                                        value="{{ old('email', $client->email) }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <x-phone-input name="phone" label="Phone Number" :value="old('phone', $client->phone)"
                                    :countryCodeId="old('country_code_id', $client->country_code_id)"
                                    :countryCodes="$countryCodes" placeholder="Enter phone number" />
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="status">Status <span class="text-danger">*</span></label>
                                    <select class="form-control" id="status" name="status" required>
                                        <option value="active" {{ old('status', $client->status) == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ old('status', $client->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                    </select>
                                    <small class="form-text text-muted">Setting to inactive will automatically disable
                                        AI</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="company_id">Company <span class="text-danger">*</span></label>
                                    <select class="form-control" id="company_id" name="company_id" required {{ $client->company_id ? 'disabled' : '' }}>
                                        <option value="">Select Company</option>
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" {{ old('company_id', $client->company_id) == $company->id ? 'selected' : '' }}>
                                                {{ $company->company_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if($client->company_id)
                                        <input type="hidden" name="company_id" value="{{ $client->company_id }}">
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="department_id">Department</label>
                                    <select class="form-control" id="department_id" name="department_id">
                                        <option value="">Select Department</option>
                                        @foreach($departments as $department)
                                            <option value="{{ $department->id }}"
                                                    data-company="{{ $department->company_id }}"
                                                    {{ old('department_id', $client->department_id) == $department->id ? 'selected' : '' }}
                                                    style="{{ $client->company_id == $department->company_id ? '' : 'display:none;' }}">
                                                {{ $department->department_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted" id="department_help">
                                        @if($client->company_id)
                                            Departments for {{ $client->company->company_name ?? 'selected company' }}
                                        @else
                                            Select a company first to see available departments
                                        @endif
                                    </small>
                                </div>
                            </div>
                        </div>
                        {{-- <div class="col-md-4">
                            <div class="form-group">
                                <label for="client_type">Client Type <span class="text-danger">*</span></label>
                                <select class="form-control" id="client_type" name="client_type" required>
                                    <option value="general" {{ old('client_type', $client->client_type) == 'general' ?
                                        'selected' : '' }}>General</option>
                                    <option value="chatwoot" {{ old('client_type', $client->client_type) == 'chatwoot' ?
                                        'selected' : '' }}>Chatwoot</option>
                                </select>
                            </div>
                        </div> --}}
                        {{-- <div class="col-md-4">
                            <div class="form-group">
                                <label for="contact_type">Contact Type</label>
                                <select class="form-control" id="contact_type" name="contact_type">
                                    <option value="visitor" {{ old('contact_type', $client->contact_type) == 'visitor' ?
                                        'selected' : '' }}>Visitor</option>
                                    <option value="lead" {{ old('contact_type', $client->contact_type) == 'lead' ?
                                        'selected' : '' }}>Lead</option>
                                    <option value="general" {{ old('contact_type', $client->contact_type) == 'general' ?
                                        'selected' : '' }}>General</option>
                                </select>
                            </div>
                        </div> --}}
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input" id="is_ai_active" name="is_ai_active"
                                    value="1" {{ old('is_ai_active', $client->is_ai_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_ai_active">
                                    <i class="mdi mdi-robot text-primary me-1"></i> AI Active
                                </label>
                            </div>
                            <small class="form-text text-muted d-block">Enable AI responses for this client</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input" id="ai_followup" name="ai_followup"
                                    value="1" {{ old('ai_followup', $client->ai_followup) ? 'checked' : '' }}>
                                <label class="form-check-label" for="ai_followup">
                                    <i class="mdi mdi-calendar-clock text-success me-1"></i> AI Followup
                                </label>

                            </div>
                            <small class="form-text text-muted d-block">Enable automated AI followup for this client</small>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input" id="is_onboarded" name="is_onboarded"
                                    value="1" {{ old('is_onboarded', $client->is_onboarded) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_onboarded">
                                    <i class="mdi mdi-check-circle text-success me-1"></i> Is Onboarded
                                </label>
                            </div>
                            <small class="form-text text-muted d-block">Mark client as onboarded to enable Client ID field.
                                Existing Client ID will be preserved when unchecked.</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="client_id" id="client_id_label">
                                <span id="label_text">Lead ID</span>
                                <span class="text-danger" id="required_asterisk" style="display: none;">*</span>
                            </label>
                            <input type="text" class="form-control" id="client_id" name="client_id"
                                value="{{ old('client_id', $client->is_onboarded ? ($client->client_id ?? '') : ($client->lead_id ?? '')) }}"
                                minlength="3" maxlength="10" pattern="(?=.*[a-zA-Z])[a-zA-Z0-9]*[^a-zA-Z0-9\s]?[a-zA-Z0-9]*"
                                title="Must be 3-10 characters with at least one alphabet. Can include numbers and one special character. No spaces allowed."
                                placeholder="e.g., CLI-001, ABC@123, TEST1" disabled>
                            <small class="form-text text-muted" id="client_id_help">
                                <span id="lead_id_help_text">Auto-generated Lead ID. Will be replaced with Client ID when
                                    onboarded.</span>
                                <span id="client_id_help_text" style="display: none;">3-10 characters. Must contain at least
                                    one alphabet, can have numbers and one special character. <strong>No
                                        spaces.</strong></span>
                            </small>
                        </div>
                    </div>
                </div>

                {{-- @if($client->client_type === 'chatwoot')
                <div class="alert alert-info">
                    <i class="mdi mdi-information"></i>
                    <strong>Note:</strong> This is a Chatwoot client. Some data may be overwritten during sync operations.
                </div>
                @endif --}}

                <div class="form-group">
                    <button type="submit" class="btn btn-gradient-primary me-2">Update Client</button>
                    <a href="{{ route('crm.clients.show', $client->id) }}" class="btn btn-light">Cancel</a>
                </div>
                </form>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.querySelector('form');
            const statusSelect = document.getElementById('status');
            const aiActiveCheckbox = document.getElementById('is_ai_active');

            // Handle status change - auto-disable AI and AI Followup when status is inactive
            const aiFollowupCheckbox = document.getElementById('ai_followup');

            if (statusSelect && aiActiveCheckbox && aiFollowupCheckbox) {
                statusSelect.addEventListener('change', function () {
                    if (this.value === 'inactive') {
                        // Show warning and uncheck both AI checkboxes
                        if (aiActiveCheckbox.checked || aiFollowupCheckbox.checked) {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Status Changed to Inactive',
                                    html: '<p>Setting client status to <strong>inactive</strong> will automatically disable:</p>' +
                                        '<ul class="text-start">' +
                                        '<li>AI Responses</li>' +
                                        '<li>AI Follow-ups</li>' +
                                        '</ul>' +
                                        '<p class="text-muted small mb-0">Both checkboxes will be unchecked when you save.</p>',
                                    confirmButtonText: 'OK, I understand',
                                    confirmButtonColor: '#ffc107'
                                });
                            }
                            aiActiveCheckbox.checked = false;
                            aiFollowupCheckbox.checked = false;
                            aiActiveCheckbox.disabled = true;
                            aiFollowupCheckbox.disabled = true;
                        }
                    } else {
                        // Re-enable checkboxes when status is active
                        aiActiveCheckbox.disabled = false;
                        aiFollowupCheckbox.disabled = false;
                        // Auto-enable AI Followup when changing from inactive to active
                        aiFollowupCheckbox.checked = true;
                    }
                });

                // Disable checkboxes on load if status is inactive
                if (statusSelect.value === 'inactive') {
                    aiActiveCheckbox.checked = false;
                    aiFollowupCheckbox.checked = false;
                    aiActiveCheckbox.disabled = true;
                    aiFollowupCheckbox.disabled = true;
                }
            }

            // Handle is_onboarded checkbox - toggle between Lead ID and Client ID
            const isOnboardedCheckbox = document.getElementById('is_onboarded');
            const clientIdInput = document.getElementById('client_id');
            const labelText = document.getElementById('label_text');
            const requiredAsterisk = document.getElementById('required_asterisk');
            const leadIdHelpText = document.getElementById('lead_id_help_text');
            const clientIdHelpText = document.getElementById('client_id_help_text');

            // Store the original lead ID value
            const originalLeadId = '{{ $client->lead_id }}';
            const existingClientId = '{{ $client->client_id }}';

            if (isOnboardedCheckbox && clientIdInput) {
                let isInitialLoad = true;

                function toggleClientIdField(isUserAction = false) {
                    const hasExistingClientId = existingClientId && existingClientId.trim() !== '';

                    if (isOnboardedCheckbox.checked) {
                        // Onboarded: Show "Client ID", enable field, make required
                        labelText.textContent = 'Client ID';
                        requiredAsterisk.style.display = 'inline';
                        clientIdInput.disabled = false;
                        clientIdInput.required = true;
                        leadIdHelpText.style.display = 'none';
                        clientIdHelpText.style.display = 'inline';

                        // If client_id already exists, always keep it
                        if (hasExistingClientId) {
                            clientIdInput.value = existingClientId;
                        } else {
                            // Only clear field if user is manually ticking and no existing client_id
                            if (isUserAction && !isInitialLoad) {
                                clientIdInput.value = '';
                            }
                        }
                    } else {
                        // Not onboarded: Show "Lead ID" or keep Client ID if it exists
                        if (hasExistingClientId) {
                            // If client_id exists, keep showing it as "Client ID" (disabled)
                            labelText.textContent = 'Client ID';
                            requiredAsterisk.style.display = 'none';
                            clientIdInput.value = existingClientId;
                            leadIdHelpText.style.display = 'none';
                            clientIdHelpText.style.display = 'inline';
                        } else {
                            // No client_id: Show "Lead ID"
                            labelText.textContent = 'Lead ID';
                            requiredAsterisk.style.display = 'none';
                            clientIdInput.value = originalLeadId;
                            leadIdHelpText.style.display = 'inline';
                            clientIdHelpText.style.display = 'none';
                        }
                        clientIdInput.disabled = true;
                        clientIdInput.required = false;
                    }
                }

                // Initialize state on page load
                toggleClientIdField(false);
                isInitialLoad = false;

                // Listen for checkbox changes
                isOnboardedCheckbox.addEventListener('change', function () {
                    toggleClientIdField(true);
                });

                // Prevent spaces from being typed
                clientIdInput.addEventListener('keydown', function (e) {
                    if (e.key === ' ' || e.keyCode === 32) {
                        e.preventDefault();
                        return false;
                    }
                });

                // Remove spaces on paste
                clientIdInput.addEventListener('paste', function (e) {
                    e.preventDefault();
                    const pastedText = (e.clipboardData || window.clipboardData).getData('text');
                    const cleanedText = pastedText.replace(/\s/g, ''); // Remove all whitespace
                    const cursorPos = this.selectionStart;
                    const currentValue = this.value;
                    const newValue = currentValue.substring(0, cursorPos) + cleanedText + currentValue.substring(this.selectionEnd);
                    this.value = newValue.substring(0, 10); // Respect max length
                    this.setSelectionRange(cursorPos + cleanedText.length, cursorPos + cleanedText.length);

                    // Trigger validation
                    this.dispatchEvent(new Event('input'));
                });

                // Real-time validation for client_id
                clientIdInput.addEventListener('input', function () {
                    // Remove any spaces that might have gotten through
                    this.value = this.value.replace(/\s/g, '');

                    const value = this.value;
                    const hasSpaces = /\s/.test(value);

                    if (value && hasSpaces) {
                        this.setCustomValidity('Spaces are not allowed in Client ID.');
                        this.classList.add('is-invalid');
                    } else if (value.length > 10) {
                        this.setCustomValidity('Client ID cannot exceed 10 characters.');
                        this.classList.add('is-invalid');
                    } else {
                        this.setCustomValidity('');
                        this.classList.remove('is-invalid');
                    }
                });

                // Form submission validation for client_id
                form.addEventListener('submit', function (e) {
                    if (isOnboardedCheckbox.checked) {
                        const value = clientIdInput.value.trim();

                        if (!value) {
                            e.preventDefault();
                            clientIdInput.classList.add('is-invalid');
                            clientIdInput.focus();

                            // Show custom error message
                            let errorDiv = clientIdInput.parentNode.querySelector('.invalid-feedback');
                            if (!errorDiv) {
                                errorDiv = document.createElement('div');
                                errorDiv.className = 'invalid-feedback';
                                errorDiv.style.display = 'block';
                                clientIdInput.parentNode.appendChild(errorDiv);
                            }
                            errorDiv.textContent = 'Client ID is required when client is onboarded.';
                            return;
                        }

                        // Check for spaces only (all other characters are allowed)
                        if (/\s/.test(value)) {
                            e.preventDefault();
                            clientIdInput.classList.add('is-invalid');
                            clientIdInput.focus();

                            // Show custom error message
                            let errorDiv = clientIdInput.parentNode.querySelector('.invalid-feedback');
                            if (!errorDiv) {
                                errorDiv = document.createElement('div');
                                errorDiv.className = 'invalid-feedback';
                                errorDiv.style.display = 'block';
                                clientIdInput.parentNode.appendChild(errorDiv);
                            }
                            errorDiv.textContent = 'Client ID cannot contain spaces. Special characters are allowed.';
                        }
                    } else {
                        // When not onboarded, ensure lead_id is submitted
                        clientIdInput.disabled = false; // Temporarily enable to submit
                    }
                });
            }

            // Department filtering based on company selection
            const companySelect = document.getElementById('company_id');
            const departmentSelect = document.getElementById('department_id');
            const departmentHelp = document.getElementById('department_help');

            if (companySelect && departmentSelect) {
                companySelect.addEventListener('change', function() {
                    const companyId = this.value;

                    // Reset department selection
                    departmentSelect.value = '';

                    if (companyId) {
                        // Show only departments belonging to selected company
                        let visibleCount = 0;
                        Array.from(departmentSelect.options).forEach(function(option) {
                            if (option.value === '') {
                                // Keep the placeholder visible
                                option.style.display = '';
                            } else if (option.dataset.company == companyId) {
                                option.style.display = '';
                                visibleCount++;
                            } else {
                                option.style.display = 'none';
                            }
                        });

                        if (visibleCount === 0 && departmentHelp) {
                            departmentHelp.textContent = 'No departments available for this company';
                        } else if (departmentHelp) {
                            departmentHelp.textContent = 'Select a department from this company';
                        }
                    } else {
                        // Hide all department options except placeholder
                        Array.from(departmentSelect.options).forEach(function(option) {
                            if (option.value !== '') {
                                option.style.display = 'none';
                            }
                        });
                        if (departmentHelp) {
                            departmentHelp.textContent = 'Select a company first to see available departments';
                        }
                    }
                });
            }
        });
    </script>
@endpush
