@extends('layouts.master')

@section('title', 'Create Client')

@section('content')
    <style>
        .form-check .form-check-input {
            margin-left: 0;
        }
    </style>
    <div class="card border-0 shadow-sm ">
        <div class="card-body">

            <div class="row">
                <div class="col-12">
                    <div class="page-header">
                        <h3 class="page-title">
                            <span class="page-title-icon bg-gradient-primary text-white me-2">
                                <i class="mdi mdi-account-plus"></i>
                            </span> Create New Client
                        </h3>
                        <!-- <nav aria-label="breadcrumb">
                    <ul class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('crm.clients.index') }}">Clients</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Create</li>
                    </ul>
                </nav> -->
                    </div>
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

                            <form method="POST" action="{{ route('crm.clients.store') }}">
                                @csrf

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="first_name">First Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="first_name" name="first_name"
                                                value="{{ old('first_name') }}" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="last_name">Last Name</label>
                                            <input type="text" class="form-control" id="last_name" name="last_name"
                                                value="{{ old('last_name') }}">
                                        </div>
                                    </div>
                                </div>

                                {{-- <div class="form-group">
                                    <label for="name">Display Name</label>
                                    <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}"
                                        placeholder="Leave empty to auto-generate from first/last name">
                                </div> --}}

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="email">Email</label>
                                            <input type="email" class="form-control" id="email" name="email"
                                                value="{{ old('email') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <x-phone-input name="phone" label="Phone Number" :value="old('phone', '')"
                                            :countryCodeId="old('country_code_id', null)" :countryCodes="$countryCodes"
                                            placeholder="Enter phone number" />
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="status">Status <span class="text-danger">*</span></label>
                                            <select class="form-control" id="status" name="status" required>
                                                <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>
                                                    Active</option>
                                                <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>
                                                    Inactive</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="company_id">Company <span class="text-danger">*</span></label>
                                            <select class="form-control" id="company_id" name="company_id" required>
                                                <option value="">Select Company</option>
                                                @foreach($companies as $company)
                                                    <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }}>
                                                        {{ $company->company_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="department_id">Department</label>
                                            <select class="form-control" id="department_id" name="department_id" {{ !old('company_id') ? 'disabled' : '' }}>
                                                <option value="">Select Department</option>
                                                @foreach($departments as $department)
                                                    <option value="{{ $department->id }}" 
                                                            data-company="{{ $department->company_id }}"
                                                            {{ old('department_id') == $department->id ? 'selected' : '' }}
                                                            style="{{ old('company_id') && old('company_id') == $department->company_id ? '' : 'display:none;' }}">
                                                        {{ $department->department_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="text-muted" id="department_help">Select a company first to see available departments</small>
                                        </div>
                                    </div>
                                </div>
                                {{-- <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="client_type">Client Type <span class="text-danger">*</span></label>
                                        <select class="form-control" id="client_type" name="client_type" required>
                                            <option value="general" {{ old('client_type')=='general' ? 'selected' : '' }}>
                                                General</option>
                                            <option value="chatwoot" {{ old('client_type')=='chatwoot' ? 'selected' : '' }}>
                                                Chatwoot</option>
                                        </select>
                                    </div>
                                </div> --}}
                                {{-- <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="contact_type">Contact Type</label>
                                        <select class="form-control" id="contact_type" name="contact_type">
                                            <option value="visitor" {{ old('contact_type')=='visitor' ? 'selected' : '' }}>
                                                Visitor</option>
                                            <!-- <option value="lead" {{ old('contact_type') == 'lead' ? 'selected' : '' }}>Lead</option> -->
                                            <option value="general" {{ old('contact_type')=='general' ? 'selected' : '' }}>
                                                General</option>
                                        </select>
                                    </div>
                                </div> --}}
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input" id="is_ai_active"
                                            name="is_ai_active" value="1" {{ old('is_ai_active', false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="is_ai_active">
                                            <i class="mdi mdi-robot text-primary me-1"></i> AI Active
                                        </label>
                                    </div>
                                    <small class="text-muted d-block"> Enable AI responses for this client</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input" id="ai_followup" name="ai_followup"
                                            value="1" {{ old('ai_followup', false) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="ai_followup">
                                            <i class="mdi mdi-calendar-clock text-success me-1"></i> AI Followup
                                        </label>
                                    </div>
                                    <small class="text-muted d-block"> Enable automated AI followup for this client</small>
                                </div>
                            </div>
                        </div>

                        <div class="form-group d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-gradient-primary me-2">Create Client</button>
                            <a href="{{ route('crm.clients.index') }}" class="btn btn-light">Cancel</a>
                        </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Company change handler - filter departments
    $('#company_id').on('change', function() {
        const companyId = $(this).val();
        const $departmentSelect = $('#department_id');
        const $departmentHelp = $('#department_help');
        
        // Reset department selection
        $departmentSelect.val('');
        
        if (companyId) {
            // Enable department dropdown
            $departmentSelect.prop('disabled', false);
            $departmentHelp.text('Select a department from this company');
            
            // Show only departments belonging to selected company
            let visibleCount = 0;
            $departmentSelect.find('option').each(function() {
                const $option = $(this);
                if ($option.val() === '') {
                    // Keep the placeholder visible
                    $option.show();
                } else if ($option.data('company') == companyId) {
                    $option.show();
                    visibleCount++;
                } else {
                    $option.hide();
                }
            });
            
            if (visibleCount === 0) {
                $departmentHelp.text('No departments available for this company');
            }
        } else {
            // Disable department dropdown
            $departmentSelect.prop('disabled', true);
            $departmentHelp.text('Select a company first to see available departments');
            
            // Hide all department options except placeholder
            $departmentSelect.find('option').each(function() {
                const $option = $(this);
                if ($option.val() !== '') {
                    $option.hide();
                }
            });
        }
    });
    
    // Trigger on page load if company is already selected (for old values)
    if ($('#company_id').val()) {
        $('#company_id').trigger('change');
        // Restore old department selection if any
        const oldDepartmentId = '{{ old('department_id') }}';
        if (oldDepartmentId) {
            $('#department_id').val(oldDepartmentId);
        }
    }
});
</script>
@endpush