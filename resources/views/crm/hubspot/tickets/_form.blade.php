@csrf

@php
    $selectedCompanyId = old('company_id', $ticket->company_id ?? '');
    $selectedDepartmentId = old('department_id', $ticket->department_id ?? '');
    $pipelinesByDepartment = $pipelines->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($pipeline) {
            return [
                'id' => $pipeline->id,
                'name' => $pipeline->label,
            ];
        })->values();
    });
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
    $statusesByDepartment = $buildOptionsByDepartment($statuses);
    $prioritiesByDepartment = $buildOptionsByDepartment($priorities);
    $sourcesByDepartment = $buildOptionsByDepartment($sources);
    $contactsByDepartment = $contacts->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($contact) {
            $displayName = trim(($contact->first_name ?? '') . ' ' . ($contact->last_name ?? ''));
            return [
                'id' => $contact->id,
                'name' => $displayName ?: ($contact->email ?? 'Unknown Contact'),
            ];
        })->values();
    });
    $crmCompaniesByDepartment = $crmCompanies->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($crmCompany) {
            return [
                'id' => $crmCompany->id,
                'name' => $crmCompany->name,
            ];
        })->values();
    });
    $dealsByDepartment = $deals->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($deal) {
            return [
                'id' => $deal->id,
                'name' => $deal->name,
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
    'selectedOwnerId' => old('owner_id', $ticket->owner_id ?? ''),
    'selectedDepartmentId' => $selectedDepartmentId,
])

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">Ticket Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" required
                value="{{ old('name', $ticket->name ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="pipeline_id">Pipeline</label>
            <select class="form-control" id="pipeline_id" name="pipeline_id"
                data-items='@json($pipelinesByDepartment)'
                data-selected="{{ old('pipeline_id', $ticket->pipeline_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($pipelinesByDepartment[$selectedDepartmentId] ?? collect()) as $pipeline)
                        <option value="{{ $pipeline['id'] }}" {{ old('pipeline_id', $ticket->pipeline_id ?? '') == $pipeline['id'] ? 'selected' : '' }}>
                            {{ $pipeline['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="status_option_id">Status</label>
            <select class="form-control" id="status_option_id" name="status_option_id"
                data-items='@json($statusesByDepartment)'
                data-selected="{{ old('status_option_id', $ticket->status_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($statusesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('status_option_id', $ticket->status_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="priority_option_id">Priority</label>
            <select class="form-control" id="priority_option_id" name="priority_option_id"
                data-items='@json($prioritiesByDepartment)'
                data-selected="{{ old('priority_option_id', $ticket->priority_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($prioritiesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('priority_option_id', $ticket->priority_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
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
                data-selected="{{ old('source_option_id', $ticket->source_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($sourcesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('source_option_id', $ticket->source_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
                            {{ $option['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="contact_id">Contact</label>
            <select class="form-control" id="contact_id" name="contact_id"
                data-items='@json($contactsByDepartment)'
                data-selected="{{ old('contact_id', $ticket->contact_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($contactsByDepartment[$selectedDepartmentId] ?? collect()) as $contact)
                        <option value="{{ $contact['id'] }}" {{ old('contact_id', $ticket->contact_id ?? '') == $contact['id'] ? 'selected' : '' }}>
                            {{ $contact['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="crm_company_id">CRM Company</label>
            <select class="form-control" id="crm_company_id" name="crm_company_id"
                data-items='@json($crmCompaniesByDepartment)'
                data-selected="{{ old('crm_company_id', $ticket->crm_company_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($crmCompaniesByDepartment[$selectedDepartmentId] ?? collect()) as $crmCompany)
                        <option value="{{ $crmCompany['id'] }}" {{ old('crm_company_id', $ticket->crm_company_id ?? '') == $crmCompany['id'] ? 'selected' : '' }}>
                            {{ $crmCompany['name'] }}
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
            <label for="deal_id">Deal</label>
            <select class="form-control" id="deal_id" name="deal_id"
                data-items='@json($dealsByDepartment)'
                data-selected="{{ old('deal_id', $ticket->deal_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($dealsByDepartment[$selectedDepartmentId] ?? collect()) as $deal)
                        <option value="{{ $deal['id'] }}" {{ old('deal_id', $ticket->deal_id ?? '') == $deal['id'] ? 'selected' : '' }}>
                            {{ $deal['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
</div>

<div class="form-group">
    <label for="description">Description</label>
    <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $ticket->description ?? '') }}</textarea>
</div>

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
<script>
$(document).ready(function() {
    const dependentSelects = [
        { selector: '#pipeline_id', placeholder: 'Select' },
        { selector: '#status_option_id', placeholder: 'Select' },
        { selector: '#priority_option_id', placeholder: 'Select' },
        { selector: '#source_option_id', placeholder: 'Select' },
        { selector: '#contact_id', placeholder: 'Select' },
        { selector: '#crm_company_id', placeholder: 'Select' },
        { selector: '#deal_id', placeholder: 'Select' },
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

