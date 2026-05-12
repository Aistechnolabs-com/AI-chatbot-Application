@csrf

@php
    $selectedCompanyId = old('company_id', $task->company_id ?? '');
    $selectedDepartmentId = old('department_id', $task->department_id ?? '');
    $selectedAssigneeId = old('assigned_to', $task->assigned_to ?? '');
    $assigneesByDepartment = $assignees
        ->flatMap(function ($assignee) {
            return $assignee->departments->map(function ($department) use ($assignee) {
                return [
                    'department_id' => $department->id,
                    'id' => $assignee->id,
                    'name' => $assignee->name,
                ];
            });
        })
        ->groupBy('department_id')
        ->map(function ($items) {
            return $items
                ->unique('id')
                ->map(function ($item) {
                    return [
                        'id' => $item['id'],
                        'name' => $item['name'],
                    ];
                })
                ->values();
        });
@endphp

@include('crm.hubspot._company_department_fields', [
    'companies' => $companies,
    'departments' => $departments,
    'selectedCompanyId' => $selectedCompanyId,
    'selectedDepartmentId' => $selectedDepartmentId,
])

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="assigned_to">Assigned To</label>
            <select class="form-control" id="assigned_to" name="assigned_to"
                data-assignees='@json($assigneesByDepartment)'
                data-selected-assignee="{{ $selectedAssigneeId }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($assigneesByDepartment[$selectedDepartmentId] ?? collect()) as $assignee)
                        <option value="{{ $assignee['id'] }}" {{ (string) $selectedAssigneeId === (string) $assignee['id'] ? 'selected' : '' }}>
                            {{ $assignee['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
            <small class="text-muted" id="assignee_help">Select a department first to see available assignees</small>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="title">Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="title" name="title" required
                value="{{ old('title', $task->title ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="status">Status</label>
            <select class="form-control" id="status" name="status">
                <option value="">Select</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->internal_name }}" {{ old('status', $task->status ?? '') == $status->internal_name ? 'selected' : '' }}>
                        {{ $status->label }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="priority">Priority</label>
            <select class="form-control" id="priority" name="priority">
                <option value="">Select</option>
                @foreach($priorities as $priority)
                    <option value="{{ $priority->internal_name }}" {{ old('priority', $task->priority ?? '') == $priority->internal_name ? 'selected' : '' }}>
                        {{ $priority->label }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="due_at">Due At</label>
            <input type="datetime-local" class="form-control" id="due_at" name="due_at"
                value="{{ old('due_at', optional($task->due_at ?? null)->format('Y-m-d\TH:i')) }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="related_type">Related Type</label>
            <select class="form-control" id="related_type" name="related_type">
                <option value="">None</option>
                <option value="crm_contact" {{ old('related_type', $task->related_type ?? '') === 'crm_contact' ? 'selected' : '' }}>Contact</option>
                <option value="crm_company" {{ old('related_type', $task->related_type ?? '') === 'crm_company' ? 'selected' : '' }}>Company</option>
                <option value="crm_deal" {{ old('related_type', $task->related_type ?? '') === 'crm_deal' ? 'selected' : '' }}>Deal</option>
                <option value="crm_ticket" {{ old('related_type', $task->related_type ?? '') === 'crm_ticket' ? 'selected' : '' }}>Ticket</option>
            </select>
        </div>
    </div>
    <div class="col-md-8">
        <div class="form-group">
            <label for="related_id">Related Record</label>
            <select class="form-control" id="related_id" name="related_id">
                <option value="">Select</option>
                @foreach($relatedOptions as $type => $items)
                    @foreach($items as $item)
                        <option value="{{ $item->id }}"
                            data-related-type="{{ $type }}"
                            data-department-id="{{ $item->department_id ?? '' }}"
                            {{ old('related_id', $task->related_id ?? '') == $item->id && old('related_type', $task->related_type ?? '') === $type ? 'selected' : '' }}>
                            {{ $type === 'crm_contact' ? trim(($item->first_name ?? '') . ' ' . ($item->last_name ?? '')) : ($item->name ?? $item->title ?? ('#' . $item->id)) }}
                        </option>
                    @endforeach
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="form-group">
    <label for="description">Description</label>
    <textarea class="form-control" id="description" name="description" rows="3">{{ old('description', $task->description ?? '') }}</textarea>
</div>

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
    <script>
        function filterRelatedOptions() {
            const type = document.getElementById('related_type').value;
            const departmentId = document.getElementById('department_id').value;
            const relatedSelect = document.getElementById('related_id');
            const options = relatedSelect.querySelectorAll('option[data-related-type]');
            relatedSelect.value = '';
            if (!departmentId) {
                relatedSelect.disabled = true;
            } else {
                relatedSelect.disabled = false;
            }
            options.forEach(option => {
                const matchesType = type && option.dataset.relatedType === type;
                const optionDept = option.dataset.departmentId;
                const matchesDepartment = !optionDept || optionDept === departmentId;
                option.style.display = matchesType && matchesDepartment ? 'block' : 'none';
            });
        }

        window.hubspotSetupDependentSelect({
            parentSelector: '#department_id',
            childSelector: '#assigned_to',
            itemsByParent: $('#assigned_to').data('assignees') || {},
            placeholder: 'Select',
            helpSelector: '#assignee_help',
            helpEmpty: 'Select a department first to see available assignees',
            helpNoItems: 'No assignees available for this department',
            helpHasItems: 'Select an assignee from this department',
            selectedId: $('#assigned_to').data('selected-assignee') || '',
        });

        document.getElementById('related_type').addEventListener('change', filterRelatedOptions);
        document.getElementById('department_id').addEventListener('change', filterRelatedOptions);
        filterRelatedOptions();
    </script>
@endpush

