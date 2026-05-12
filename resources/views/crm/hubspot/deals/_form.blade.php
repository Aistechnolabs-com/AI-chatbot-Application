@csrf

@php
    $selectedCompanyId = old('company_id', $deal->company_id ?? '');
    $selectedDepartmentId = old('department_id', $deal->department_id ?? '');
    $globalPipelines = $pipelines->whereNull('department_id')->map(function ($pipeline) {
        return [
            'id' => $pipeline->id,
            'name' => $pipeline->label,
        ];
    })->values();
    $pipelinesByDepartment = $pipelines->whereNotNull('department_id')
        ->groupBy('department_id')
        ->map(function ($items) {
            return $items->map(function ($pipeline) {
                return [
                    'id' => $pipeline->id,
                    'name' => $pipeline->label,
                ];
            })->values();
        });
    foreach ($departments->pluck('id') as $departmentId) {
        $pipelinesByDepartment[$departmentId] = ($pipelinesByDepartment[$departmentId] ?? collect())
            ->concat($globalPipelines)
            ->values();
    }
    $stagesByPipeline = $stages->groupBy('pipeline_id')->map(function ($items) {
        return $items->map(function ($stage) {
            return [
                'id' => $stage->id,
                'name' => $stage->label,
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
    $dealTypesByDepartment = $buildOptionsByDepartment($dealTypes);
    $prioritiesByDepartment = $buildOptionsByDepartment($priorities);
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
@endphp

@include('crm.hubspot._company_department_fields', [
    'companies' => $companies,
    'departments' => $departments,
    'selectedCompanyId' => $selectedCompanyId,
    'selectedDepartmentId' => $selectedDepartmentId,
])

@include('crm.hubspot._owner_field', [
    'owners' => $owners,
    'selectedOwnerId' => old('owner_id', $deal->owner_id ?? ''),
    'selectedDepartmentId' => $selectedDepartmentId,
])

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="name">Deal Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" required
                value="{{ old('name', $deal->name ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="amount">Amount</label>
            <input type="number" step="0.01" class="form-control" id="amount" name="amount"
                value="{{ old('amount', $deal->amount ?? '') }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="close_date">Close Date</label>
            <input type="date" class="form-control" id="close_date" name="close_date"
                value="{{ old('close_date', optional($deal->close_date ?? null)->format('Y-m-d')) }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="pipeline_id">Pipeline <span class="text-danger">*</span></label>
            <select class="form-control" id="pipeline_id" name="pipeline_id" required
                data-items='@json($pipelinesByDepartment)'
                data-selected="{{ old('pipeline_id', $deal->pipeline_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select Pipeline</option>
                @if($selectedDepartmentId)
                    @foreach(($pipelinesByDepartment[$selectedDepartmentId] ?? collect()) as $pipeline)
                        <option value="{{ $pipeline['id'] }}" {{ old('pipeline_id', $deal->pipeline_id ?? '') == $pipeline['id'] ? 'selected' : '' }}>
                            {{ $pipeline['name'] }}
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
            <label for="stage_id">Stage <span class="text-danger">*</span></label>
            <select class="form-control" id="stage_id" name="stage_id" required
                data-items='@json($stagesByPipeline)'
                data-selected="{{ old('stage_id', $deal->stage_id ?? '') }}"
                {{ old('pipeline_id', $deal->pipeline_id ?? '') ? '' : 'disabled' }}>
                <option value="">Select Stage</option>
                @if(old('pipeline_id', $deal->pipeline_id ?? ''))
                    @foreach(($stagesByPipeline[old('pipeline_id', $deal->pipeline_id ?? '')] ?? collect()) as $stage)
                        <option value="{{ $stage['id'] }}" {{ old('stage_id', $deal->stage_id ?? '') == $stage['id'] ? 'selected' : '' }}>
                            {{ $stage['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="deal_type_option_id">Deal Type</label>
            <select class="form-control" id="deal_type_option_id" name="deal_type_option_id"
                data-items='@json($dealTypesByDepartment)'
                data-selected="{{ old('deal_type_option_id', $deal->deal_type_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($dealTypesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('deal_type_option_id', $deal->deal_type_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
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
                data-selected="{{ old('priority_option_id', $deal->priority_option_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($prioritiesByDepartment[$selectedDepartmentId] ?? collect()) as $option)
                        <option value="{{ $option['id'] }}" {{ old('priority_option_id', $deal->priority_option_id ?? '') == $option['id'] ? 'selected' : '' }}>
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
            <label for="primary_contact_id">Primary Contact</label>
            <select class="form-control" id="primary_contact_id" name="primary_contact_id"
                data-items='@json($contactsByDepartment)'
                data-selected="{{ old('primary_contact_id', $deal->primary_contact_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($contactsByDepartment[$selectedDepartmentId] ?? collect()) as $contact)
                        <option value="{{ $contact['id'] }}" {{ old('primary_contact_id', $deal->primary_contact_id ?? '') == $contact['id'] ? 'selected' : '' }}>
                            {{ $contact['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="primary_company_id">Primary Company</label>
            <select class="form-control" id="primary_company_id" name="primary_company_id"
                data-items='@json($crmCompaniesByDepartment)'
                data-selected="{{ old('primary_company_id', $deal->primary_company_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($crmCompaniesByDepartment[$selectedDepartmentId] ?? collect()) as $crmCompany)
                        <option value="{{ $crmCompany['id'] }}" {{ old('primary_company_id', $deal->primary_company_id ?? '') == $crmCompany['id'] ? 'selected' : '' }}>
                            {{ $crmCompany['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
</div>

<div class="mt-4">
    <h6>Line Items</h6>
    <div class="table-responsive">
        <table class="table table-bordered align-middle" id="line-items-table">
            <thead class="table-light">
                <tr>
                    <th>Label</th>
                    <th style="width: 120px;">Qty</th>
                    <th style="width: 160px;">Unit Price</th>
                    <th style="width: 60px;"></th>
                </tr>
            </thead>
            <tbody>
                @php
                    $lineItems = old('line_items.label') ?? ($deal->lineItems ?? collect())->pluck('label')->toArray();
                @endphp
                @if(!empty($lineItems))
                    @foreach($lineItems as $index => $label)
                        <tr>
                            <td>
                                <input type="text" class="form-control" name="line_items[label][]" value="{{ $label }}">
                            </td>
                            <td>
                                <input type="number" class="form-control" name="line_items[quantity][]"
                                    value="{{ old('line_items.quantity.' . $index, $deal->lineItems[$index]->quantity ?? 1) }}">
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control" name="line_items[unit_price][]"
                                    value="{{ old('line_items.unit_price.' . $index, $deal->lineItems[$index]->unit_price ?? 0) }}">
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-outline-danger remove-line-item">
                                    <i class="mdi mdi-delete"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                @else
                    <tr>
                        <td>
                            <input type="text" class="form-control" name="line_items[label][]" placeholder="Item label">
                        </td>
                        <td>
                            <input type="number" class="form-control" name="line_items[quantity][]" value="1">
                        </td>
                        <td>
                            <input type="number" step="0.01" class="form-control" name="line_items[unit_price][]" value="0">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-outline-danger remove-line-item">
                                <i class="mdi mdi-delete"></i>
                            </button>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    <button type="button" class="btn btn-outline-primary btn-sm" id="add-line-item">
        <i class="mdi mdi-plus"></i> Add Line Item
    </button>
</div>

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
    <script>
        document.getElementById('add-line-item').addEventListener('click', () => {
            const tbody = document.querySelector('#line-items-table tbody');
            const row = document.createElement('tr');
            row.innerHTML = `
                <td><input type="text" class="form-control" name="line_items[label][]" placeholder="Item label"></td>
                <td><input type="number" class="form-control" name="line_items[quantity][]" value="1"></td>
                <td><input type="number" step="0.01" class="form-control" name="line_items[unit_price][]" value="0"></td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-line-item">
                        <i class="mdi mdi-delete"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });

        document.addEventListener('click', (event) => {
            if (event.target.closest('.remove-line-item')) {
                const row = event.target.closest('tr');
                const tbody = row.parentElement;
                if (tbody.children.length > 1) {
                    row.remove();
                }
            }
        });
        $(document).ready(function() {
            const $pipelineSelect = $('#pipeline_id');
            const $stageSelect = $('#stage_id');
            window.hubspotSetupDependentSelect({
                parentSelector: '#department_id',
                childSelector: '#pipeline_id',
                itemsByParent: $pipelineSelect.data('items') || {},
                placeholder: 'Select Pipeline',
                selectedId: $pipelineSelect.data('selected') || '',
                triggerChange: true,
            });
            window.hubspotSetupDependentSelect({
                parentSelector: '#pipeline_id',
                childSelector: '#stage_id',
                itemsByParent: $stageSelect.data('items') || {},
                placeholder: 'Select Stage',
                selectedId: $stageSelect.data('selected') || '',
            });

            ['#deal_type_option_id', '#priority_option_id', '#primary_contact_id', '#primary_company_id'].forEach((selector) => {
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

