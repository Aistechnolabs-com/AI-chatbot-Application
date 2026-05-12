@php
    $selectedCompanyId = $selectedCompanyId ?? '';
    $selectedDepartmentId = $selectedDepartmentId ?? '';
    $companyRequired = $companyRequired ?? true;
    $departmentRequired = $departmentRequired ?? true;
    $departmentsByCompany = $departments
        ->groupBy('company_id')
        ->map(function ($items) {
            return $items->map(function ($department) {
                return [
                    'id' => $department->id,
                    'name' => $department->department_name,
                ];
            })->values();
        });
@endphp

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="company_id">Company @if($companyRequired)<span class="text-danger">*</span>@endif</label>
            <select class="form-control" id="company_id" name="company_id" @if($companyRequired)required @endif>
                <option value="">Select Company</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}" {{ (string) $selectedCompanyId === (string) $company->id ? 'selected' : '' }}>
                        {{ $company->company_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="department_id">Department @if($departmentRequired)<span class="text-danger">*</span>@endif</label>
            <select class="form-control" id="department_id" name="department_id" @if($departmentRequired)required @endif
                data-departments='@json($departmentsByCompany)'
                data-selected-department="{{ $selectedDepartmentId }}"
                {{ $selectedCompanyId ? '' : 'disabled' }}>
                <option value="">Select Department</option>
                @foreach($departments as $department)
                    @if($selectedCompanyId && (string) $selectedCompanyId === (string) $department->company_id)
                        <option value="{{ $department->id }}"
                            {{ (string) $selectedDepartmentId === (string) $department->id ? 'selected' : '' }}>
                            {{ $department->department_name }}
                        </option>
                    @endif
                @endforeach
            </select>
            <small class="text-muted" id="department_help">Select a company first to see available departments</small>
        </div>
    </div>
</div>

@include('crm.hubspot._company_department_filter', [
    'selectedCompanyId' => $selectedCompanyId,
    'selectedDepartmentId' => $selectedDepartmentId,
])

