@csrf

@php
    $selectedCompanyId = old('company_id', $note->company_id ?? ($selectedCompanyId ?? ''));
    $selectedDepartmentId = old('department_id', $note->department_id ?? ($selectedDepartmentId ?? ''));
    $selectedContactId = old('contact_id', $note->contact_id ?? ($selectedContactId ?? ''));
    $contactsByDepartment = $contacts->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($contact) {
            $displayName = trim(($contact->first_name ?? '') . ' ' . ($contact->last_name ?? ''));
            return [
                'id' => $contact->id,
                'name' => $displayName ?: ($contact->email ?? 'Unknown Contact'),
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

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="contact_id">Contact <span class="text-danger">*</span></label>
            <select class="form-control" id="contact_id" name="contact_id" required
                data-items='@json($contactsByDepartment)'
                data-selected="{{ $selectedContactId }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($contactsByDepartment[$selectedDepartmentId] ?? collect()) as $contact)
                        <option value="{{ $contact['id'] }}" {{ (string) $selectedContactId === (string) $contact['id'] ? 'selected' : '' }}>
                            {{ $contact['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="title">Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="title" name="title" required
                value="{{ old('title', $note->title ?? '') }}">
        </div>
    </div>
</div>

<div class="form-group">
    <label for="description">Description</label>
    <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $note->description ?? '') }}</textarea>
</div>

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
<script>
$(document).ready(function() {
    const $contactSelect = $('#contact_id');
    if (!$contactSelect.length) {
        return;
    }
    window.hubspotSetupDependentSelect({
        parentSelector: '#department_id',
        childSelector: '#contact_id',
        itemsByParent: $contactSelect.data('items') || {},
        placeholder: 'Select',
        selectedId: $contactSelect.data('selected') || '',
    });
});
</script>
@endpush

