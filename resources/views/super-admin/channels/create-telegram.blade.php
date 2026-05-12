@extends('layouts.master')

@section('title', 'Create Telegram Channel')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Create Telegram Channel</h4>
            </div>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger">
            <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-send-circle text-primary me-2" style="font-size: 1.5rem;"></i>
                        <h4 class="header-title mb-0">Telegram Bot Configuration</h4>
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="mdi mdi-information me-2"></i>
                        <strong>Setup Instructions:</strong>
                        <ol class="mb-0 mt-2">
                            <li>Open <a href="https://t.me/BotFather" target="_blank">@BotFather</a> on Telegram and create a new bot using <code>/newbot</code>.</li>
                            <li>Copy the <strong>Bot Token</strong> provided by BotFather and paste it below.</li>
                            <li>The webhook will be registered automatically when you save.</li>
                        </ol>
                    </div>

                    <form action="{{ route('super-admin.channels.store-telegram') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Channel Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                           id="name" name="name" value="{{ old('name') }}"
                                           placeholder="e.g., AIS Telegram Bot" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="company_id" class="form-label">Company</label>
                                    <select class="form-select @error('company_id') is-invalid @enderror" id="company_id" name="company_id">
                                        <option value="">Select a company</option>
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }}>
                                                {{ $company->company_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('company_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="bot_token" class="form-label">Bot Token <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control @error('bot_token') is-invalid @enderror"
                                       id="bot_token" name="bot_token" value="{{ old('bot_token') }}"
                                       placeholder="e.g., 123456789:ABCdefGHIjklMNOpqrSTUvwxYZ" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleToken">
                                    <i class="mdi mdi-eye-outline" id="toggleTokenIcon"></i>
                                </button>
                            </div>
                            @error('bot_token')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">The token provided by @BotFather. This will be validated before saving.</small>
                        </div>

                        <div class="mb-3">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select @error('department_id') is-invalid @enderror"
                                    id="department_id"
                                    name="department_id"
                                    {{ old('company_id') ? '' : 'disabled' }}>
                                <option value="">{{ old('company_id') ? 'Select Department' : 'Select company first' }}</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}"
                                            data-company-id="{{ $dept->company_id }}"
                                            {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                        {{ $dept->department_name }} ({{ $dept->company->company_name ?? 'N/A' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('department_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Select a company first. Departments are filtered based on selected company.</small>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      id="description" name="description" rows="3"
                                      placeholder="Brief description of this Telegram channel's purpose">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="text-end">
                            <a href="{{ route('super-admin.channels.index') }}" class="btn btn-secondary me-2">
                                <i class="mdi mdi-arrow-left me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-send-circle me-1"></i> Create Telegram Channel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const companySelect = document.getElementById('company_id');
    const departmentSelect = document.getElementById('department_id');

    @php
        $departmentsData = $departments->map(function ($dept) {
            return [
                'id' => $dept->id,
                'name' => $dept->department_name,
                'company_id' => $dept->company_id,
                'company_name' => $dept->company->company_name ?? 'N/A',
            ];
        })->values();
    @endphp
    const allDepartments = @json($departmentsData);

    const oldDepartmentId = '{{ old('department_id') }}';

    function updateDepartmentDropdown(selectedCompanyId) {
        const previousValue = departmentSelect.value;
        const hasCompany = !!selectedCompanyId;
        const allowedDepartments = hasCompany
            ? allDepartments.filter((dept) => String(dept.company_id) === String(selectedCompanyId))
            : [];

        departmentSelect.disabled = !hasCompany;
        departmentSelect.innerHTML = `<option value="">${hasCompany ? 'Select Department' : 'Select company first'}</option>`;

        allowedDepartments.forEach((dept) => {
            const option = document.createElement('option');
            option.value = dept.id;
            option.textContent = dept.name;
            departmentSelect.appendChild(option);
        });

        const preferredValue = previousValue || oldDepartmentId;
        if (preferredValue && allowedDepartments.some((dept) => String(dept.id) === String(preferredValue))) {
            departmentSelect.value = preferredValue;
        } else {
            departmentSelect.value = '';
        }

        if (hasCompany && allowedDepartments.length === 0) {
            const noDataOption = document.createElement('option');
            noDataOption.value = '';
            noDataOption.textContent = 'No departments found for selected company';
            noDataOption.disabled = true;
            departmentSelect.appendChild(noDataOption);
        }
    }

    companySelect.addEventListener('change', function() {
        updateDepartmentDropdown(this.value);
    });

    updateDepartmentDropdown(companySelect.value);

    // Toggle bot token visibility
    const toggleBtn = document.getElementById('toggleToken');
    const tokenInput = document.getElementById('bot_token');
    const toggleIcon = document.getElementById('toggleTokenIcon');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            if (tokenInput.type === 'password') {
                tokenInput.type = 'text';
                toggleIcon.className = 'mdi mdi-eye-off-outline';
            } else {
                tokenInput.type = 'password';
                toggleIcon.className = 'mdi mdi-eye-outline';
            }
        });
    }
});
</script>
@endsection
