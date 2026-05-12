@php
    $selectedCompanyId = old('company_id', $option->company_id ?? '');
    $selectedDepartmentId = old('department_id', $option->department_id ?? '');
    $isActive = old('is_active', $option->is_active ?? true);
    $oldIsGlobal = old('is_global', null);
    if ($oldIsGlobal !== null) {
        $isGlobal = (bool) $oldIsGlobal;
    } else {
        $isGlobal = ($selectedCompanyId === '' || $selectedCompanyId === null)
            && ($selectedDepartmentId === '' || $selectedDepartmentId === null);
    }
    $canSetGlobal = auth()->user()->can('create global crm options') || auth()->user()->can('edit global crm options');
    $showPipeline = $config['show_pipeline'] ?? false;
    $showProbability = $config['show_probability'] ?? false;
    $showOutcome = $config['show_outcome'] ?? false;
    $showSort = $config['show_sort'] ?? true;
    $showStatus = $config['show_status'] ?? true;
@endphp

@include('crm.hubspot._company_department_fields', [
    'companies' => $companies,
    'departments' => $departments,
    'selectedCompanyId' => $selectedCompanyId,
    'selectedDepartmentId' => $selectedDepartmentId,
    'companyRequired' => false,
    'departmentRequired' => false,
])

@if($canSetGlobal)
    <div class="row">
        <div class="col-md-6">
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="is_global" name="is_global" value="1"
                    {{ $isGlobal ? 'checked' : '' }}>
                <label class="form-check-label" for="is_global">Global option (applies to all companies)</label>
            </div>
        </div>
    </div>
@endif

@if($showPipeline)
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label for="pipeline_id">Pipeline <span class="text-danger">*</span></label>
                <select class="form-control" id="pipeline_id" name="pipeline_id" required>
                    <option value="">Select</option>
                    @foreach($pipelines ?? [] as $pipeline)
                        <option value="{{ $pipeline->id }}" {{ old('pipeline_id', $option->pipeline_id ?? '') == $pipeline->id ? 'selected' : '' }}>
                            {{ $pipeline->label }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
@endif

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="label">Label <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="label" name="label" required
                value="{{ old('label', $option->label ?? '') }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="internal_name">Internal Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="internal_name" name="internal_name" required
                value="{{ old('internal_name', $option->internal_name ?? '') }}">
            <small class="text-muted">Must be unique within the selected company and department.</small>
        </div>
    </div>
</div>

@if($showProbability || $showOutcome)
    <div class="row">
        @if($showProbability)
            <div class="col-md-4">
                <div class="form-group">
                    <label for="probability">Probability (%)</label>
                    <input type="number" class="form-control" id="probability" name="probability" min="0" max="100"
                        value="{{ old('probability', $option->probability ?? 0) }}">
                </div>
            </div>
        @endif
        @if($showOutcome)
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="is_won" name="is_won" value="1"
                        {{ old('is_won', $option->is_won ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_won">Won stage</label>
                </div>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="is_lost" name="is_lost" value="1"
                        {{ old('is_lost', $option->is_lost ?? false) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_lost">Lost stage</label>
                </div>
            </div>
        @endif
    </div>
@endif

@push('scripts')
<script>
$(document).ready(function() {
    const $globalToggle = $('#is_global');
    if (!$globalToggle.length) {
        return;
    }
    const $companySelect = $('#company_id');
    const $departmentSelect = $('#department_id');

    function toggleGlobalFields() {
        const isGlobal = $globalToggle.is(':checked');
        $companySelect.prop('disabled', isGlobal);
        $departmentSelect.prop('disabled', isGlobal);
        $companySelect.prop('required', !isGlobal);
        $departmentSelect.prop('required', !isGlobal);
        if (isGlobal) {
            $companySelect.val('');
            $departmentSelect.val('');
        }
    }

    $globalToggle.on('change', toggleGlobalFields);
    toggleGlobalFields();
});
</script>
@endpush

@if($showSort || $showStatus)
    <div class="row">
        @if($showSort)
            <div class="col-md-4">
                <div class="form-group">
                    <label for="sort_order">Sort Order</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order" min="0"
                        value="{{ old('sort_order', $option->sort_order ?? 0) }}">
                </div>
            </div>
        @endif
        @if($showStatus)
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                        {{ $isActive ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
        @endif
    </div>
@endif

