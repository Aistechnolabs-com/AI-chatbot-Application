@csrf

@php
    $selectedCompanyId = old('company_id', $crmCompany->company_id ?? '');
    $selectedDepartmentId = old('department_id', $crmCompany->department_id ?? '');
    $buildOptionsByDepartment = function ($options) use ($departments) {
        $globalOptions = $options->whereNull('department_id')
            ->map(function ($option) {
                return [
                    'id' => $option->id,
                    'name' => $option->label,
                ];
            })
            ->values();
        $byDepartment = $options->whereNotNull('department_id')
            ->groupBy('department_id')
            ->map(function ($items) {
                return $items->map(function ($option) {
                    return [
                        'id' => $option->id,
                        'name' => $option->label,
                    ];
                })->values();
            });
        foreach ($departments->pluck('id') as $departmentId) {
            $byDepartment[$departmentId] = ($byDepartment[$departmentId] ?? collect())->concat($globalOptions)->values();
        }
        return $byDepartment;
    };
    $industriesByDepartment = $buildOptionsByDepartment($industries);
    $typesByDepartment = $buildOptionsByDepartment($types);
@endphp

@include('crm.hubspot._company_department_fields', [
    'companies' => $companies,
    'departments' => $departments,
    'selectedCompanyId' => $selectedCompanyId,
    'selectedDepartmentId' => $selectedDepartmentId,
])

@include('crm.hubspot._owner_field', [
    'owners' => $owners,
    'selectedOwnerId' => old('owner_id', $crmCompany->owner_id ?? ''),
    'selectedDepartmentId' => $selectedDepartmentId,
])

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">Company Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" required
                value="{{ old('name', $crmCompany->name ?? '') }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="domain">Domain</label>
            <input type="text" class="form-control" id="domain" name="domain"
                value="{{ old('domain', $crmCompany->domain ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="industry_option_id">Industry</label>
            <select class="form-control" id="industry_option_id" name="industry_option_id"
                data-items='@json($industriesByDepartment)'
                data-selected="{{ old('industry_option_id', $crmCompany->industry_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($industriesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('industry_option_id', $crmCompany->industry_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="type_option_id">Type</label>
            <select class="form-control" id="type_option_id" name="type_option_id"
                data-items='@json($typesByDepartment)'
                data-selected="{{ old('type_option_id', $crmCompany->type_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($typesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('type_option_id', $crmCompany->type_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
</div>

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
<script>
$(document).ready(function() {
    ['#industry_option_id', '#type_option_id'].forEach((selector) => {
        const $child = $(selector);
        if (!$child.length) {
            return;
        }
        window.hubspotSetupDependentSelect({
            parentSelector: '#department_id',
            childSelector: selector,
            itemsByParent: $child.data('items') || {},
            placeholder: 'Select',
            selectedId: $child.data('selected') || '',
        });
    });
});
</script>
@endpush

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="city">City</label>
            <input type="text" class="form-control" id="city" name="city"
                value="{{ old('city', $crmCompany->city ?? '') }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="state_region">State / Region</label>
            <input type="text" class="form-control" id="state_region" name="state_region"
                value="{{ old('state_region', $crmCompany->state_region ?? '') }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="postal_code">Postal Code</label>
            <input type="text" class="form-control" id="postal_code" name="postal_code"
                value="{{ old('postal_code', $crmCompany->postal_code ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="employees_count">Employees</label>
            <input type="number" class="form-control" id="employees_count" name="employees_count"
                value="{{ old('employees_count', $crmCompany->employees_count ?? '') }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="annual_revenue">Annual Revenue</label>
            <input type="number" step="0.01" class="form-control" id="annual_revenue" name="annual_revenue"
                value="{{ old('annual_revenue', $crmCompany->annual_revenue ?? '') }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="timezone">Timezone</label>
            <input type="text" class="form-control" id="timezone" name="timezone"
                value="{{ old('timezone', $crmCompany->timezone ?? '') }}">
        </div>
    </div>
</div>

<div class="form-group">
    <label for="linkedin_url">LinkedIn URL</label>
    <input type="url" class="form-control" id="linkedin_url" name="linkedin_url"
        value="{{ old('linkedin_url', $crmCompany->linkedin_url ?? '') }}">
</div>

<div class="form-group">
    <label for="description">Description</label>
    <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $crmCompany->description ?? '') }}</textarea>
</div>

