@csrf

@php
    $selectedCompanyId = old('company_id', $contact->company_id ?? '');
    $selectedDepartmentId = old('department_id', $contact->department_id ?? '');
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
    $leadStatusesByDepartment = $buildOptionsByDepartment($leadStatuses);
    $regionsByDepartment = $buildOptionsByDepartment($regions);
    $industriesByDepartment = $buildOptionsByDepartment($industries);
    $sourcesByDepartment = $buildOptionsByDepartment($sources);
    $followupsByDepartment = $buildOptionsByDepartment($followups);
    $crmCompaniesByDepartment = $crmCompanies->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($crmCompany) {
            return [
                'id' => $crmCompany->id,
                'name' => $crmCompany->name,
            ];
        })->values();
    });
    $clientsByDepartment = $clients->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($client) {
            $displayName = $client->display_name ?? trim(($client->first_name ?? '') . ' ' . ($client->last_name ?? ''));
            return [
                'id' => $client->id,
                'name' => $displayName ?: ($client->email ?? 'Unknown Client'),
            ];
        })->values();
    });
@endphp

@include('crm.hubspot._company_department_fields', [
    'companies' => $companies,
    'departments' => $departments,
    'selectedCompanyId' => $selectedCompanyId,
    'selectedDepartmentId' => $selectedDepartmentId,
])
@include('crm.hubspot._owner_field', [
    'owners' => $owners,
    'selectedOwnerId' => old('owner_id', $contact->owner_id ?? ''),
    'selectedDepartmentId' => $selectedDepartmentId,
])

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" class="form-control" id="first_name" name="first_name"
                value="{{ old('first_name', $contact->first_name ?? '') }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" class="form-control" id="last_name" name="last_name"
                value="{{ old('last_name', $contact->last_name ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email"
                value="{{ old('email', $contact->email ?? '') }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="mobile_phone">Mobile Phone</label>
            <input type="text" class="form-control" id="mobile_phone" name="mobile_phone"
                value="{{ old('mobile_phone', $contact->mobile_phone ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="job_title">Job Title</label>
            <input type="text" class="form-control" id="job_title" name="job_title"
                value="{{ old('job_title', $contact->job_title ?? '') }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="form_url">Form URL</label>
            <input type="url" class="form-control" id="form_url" name="form_url"
                value="{{ old('form_url', $contact->form_url ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="country_region">Country / Region</label>
            <input type="text" class="form-control" id="country_region" name="country_region"
                value="{{ old('country_region', $contact->country_region ?? '') }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="skype">Skype</label>
            <input type="text" class="form-control" id="skype" name="skype"
                value="{{ old('skype', $contact->skype ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="meeting_schedule_date">Meeting Schedule Date</label>
            <input type="date" class="form-control" id="meeting_schedule_date" name="meeting_schedule_date"
                value="{{ old('meeting_schedule_date', optional($contact->meeting_schedule_date ?? null)->format('Y-m-d')) }}">
        </div>
    </div>
</div>

<div class="form-group">
    <label for="message">Message</label>
    <textarea class="form-control" id="message" name="message" rows="3">{{ old('message', $contact->message ?? '') }}</textarea>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="lead_status_option_id">Lead Status</label>
            <select class="form-control" id="lead_status_option_id" name="lead_status_option_id"
                data-items='@json($leadStatusesByDepartment)'
                data-selected="{{ old('lead_status_option_id', $contact->lead_status_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($leadStatusesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('lead_status_option_id', $contact->lead_status_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="region_option_id">Region</label>
            <select class="form-control" id="region_option_id" name="region_option_id"
                data-items='@json($regionsByDepartment)'
                data-selected="{{ old('region_option_id', $contact->region_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($regionsByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('region_option_id', $contact->region_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="industry_option_id">Industry</label>
            <select class="form-control" id="industry_option_id" name="industry_option_id"
                data-items='@json($industriesByDepartment)'
                data-selected="{{ old('industry_option_id', $contact->industry_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($industriesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('industry_option_id', $contact->industry_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="source_option_id">Source</label>
            <select class="form-control" id="source_option_id" name="source_option_id"
                data-items='@json($sourcesByDepartment)'
                data-selected="{{ old('source_option_id', $contact->source_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($sourcesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('source_option_id', $contact->source_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="followup_option_id">Follow Up</label>
            <select class="form-control" id="followup_option_id" name="followup_option_id"
                data-items='@json($followupsByDepartment)'
                data-selected="{{ old('followup_option_id', $contact->followup_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($followupsByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('followup_option_id', $contact->followup_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="crm_company_id">CRM Company</label>
            <select class="form-control" id="crm_company_id" name="crm_company_id"
                data-items='@json($crmCompaniesByDepartment)'
                data-selected="{{ old('crm_company_id', $contact->crm_company_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($crmCompaniesByDepartment[$selectedDepartmentId] ?? collect()) as $crmCompany)
                        <option value="{{ $crmCompany['id'] }}" {{ old('crm_company_id', $contact->crm_company_id ?? '') == $crmCompany['id'] ? 'selected' : '' }}>
                            {{ $crmCompany['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="client_id">Linked Client</label>
            <select class="form-control" id="client_id" name="client_id"
                data-items='@json($clientsByDepartment)'
                data-selected="{{ old('client_id', $contact->client_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($clientsByDepartment[$selectedDepartmentId] ?? collect()) as $client)
                        <option value="{{ $client['id'] }}" {{ old('client_id', $contact->client_id ?? '') == $client['id'] ? 'selected' : '' }}>
                            {{ $client['name'] }}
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
    const dependentSelects = [
        { selector: '#lead_status_option_id', placeholder: 'Select' },
        { selector: '#region_option_id', placeholder: 'Select' },
        { selector: '#industry_option_id', placeholder: 'Select' },
        { selector: '#source_option_id', placeholder: 'Select' },
        { selector: '#followup_option_id', placeholder: 'Select' },
        { selector: '#crm_company_id', placeholder: 'Select' },
        { selector: '#client_id', placeholder: 'Select' },
    ];

    dependentSelects.forEach((config) => {
        const $child = $(config.selector);
        if (!$child.length) {
            return;
        }
        window.hubspotSetupDependentSelect({
            parentSelector: '#department_id',
            childSelector: config.selector,
            itemsByParent: $child.data('items') || {},
            placeholder: config.placeholder,
            selectedId: $child.data('selected') || '',
        });
    });
});
</script>
@endpush

