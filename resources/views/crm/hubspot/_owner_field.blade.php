@php
    $selectedOwnerId = $selectedOwnerId ?? '';
    $selectedDepartmentId = $selectedDepartmentId ?? '';
    $ownerRequired = $ownerRequired ?? false;
    $ownersByDepartment = $owners
        ->flatMap(function ($owner) {
            return $owner->departments->map(function ($department) use ($owner) {
                return [
                    'department_id' => $department->id,
                    'id' => $owner->id,
                    'name' => $owner->name,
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

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="owner_id">Owner @if($ownerRequired)<span class="text-danger">*</span>@endif</label>
            <select class="form-control" id="owner_id" name="owner_id" @if($ownerRequired)required @endif
                data-owners='@json($ownersByDepartment)'
                data-selected-owner="{{ $selectedOwnerId }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select Owner</option>
                @if($selectedDepartmentId)
                    @foreach(($ownersByDepartment[$selectedDepartmentId] ?? collect()) as $owner)
                        <option value="{{ $owner['id'] }}" {{ (string) $selectedOwnerId === (string) $owner['id'] ? 'selected' : '' }}>
                            {{ $owner['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
            <small class="text-muted" id="owner_help">Select a department first to see available owners</small>
        </div>
    </div>
</div>

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
<script>
$(document).ready(function() {
    const $ownerSelect = $('#owner_id');
    if (!$ownerSelect.length) {
        return;
    }

    window.hubspotSetupDependentSelect({
        parentSelector: '#department_id',
        childSelector: '#owner_id',
        itemsByParent: $ownerSelect.data('owners') || {},
        placeholder: 'Select Owner',
        helpSelector: '#owner_help',
        helpEmpty: 'Select a department first to see available owners',
        helpNoItems: 'No owners available for this department',
        helpHasItems: 'Select an owner from this department',
        selectedId: $ownerSelect.data('selected-owner') || '',
    });
});
</script>
@endpush

