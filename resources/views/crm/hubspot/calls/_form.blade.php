@csrf

@php
    $selectedCompanyId = old('company_id', $call->company_id ?? '');
    $selectedDepartmentId = old('department_id', $call->department_id ?? '');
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
    $ticketsByDepartment = $tickets->groupBy('department_id')->map(function ($items) {
        return $items->map(function ($ticket) {
            return [
                'id' => $ticket->id,
                'name' => $ticket->name,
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
    'selectedOwnerId' => old('owner_id', $call->owner_id ?? ''),
    'selectedDepartmentId' => $selectedDepartmentId,
])

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" class="form-control" id="subject" name="subject"
                value="{{ old('subject', $call->subject ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-group">
            <label for="started_at">Started At</label>
            <input type="datetime-local" class="form-control" id="started_at" name="started_at"
                value="{{ old('started_at', optional($call->started_at ?? null)->format('Y-m-d\TH:i')) }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="duration_seconds">Duration (seconds) <span class="text-danger">*</span></label>
            <input type="number" class="form-control" id="duration_seconds" name="duration_seconds" required
                value="{{ old('duration_seconds', $call->duration_seconds ?? 0) }}">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group">
            <label for="direction">Direction</label>
            <select class="form-control" id="direction" name="direction">
                <option value="">Select</option>
                @foreach($directions as $direction)
                    <option value="{{ $direction }}" {{ old('direction', $call->direction ?? '') == $direction ? 'selected' : '' }}>
                        {{ ucfirst(str_replace('_', ' ', $direction)) }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="outcome">Outcome</label>
            <select class="form-control" id="outcome" name="outcome">
                <option value="">Select</option>
                @foreach($outcomes as $outcome)
                    <option value="{{ $outcome }}" {{ old('outcome', $call->outcome ?? '') == $outcome ? 'selected' : '' }}>
                        {{ ucfirst(str_replace('_', ' ', $outcome)) }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label for="contact_id">Contact</label>
            <select class="form-control" id="contact_id" name="contact_id"
                data-items='@json($contactsByDepartment)'
                data-selected="{{ old('contact_id', $call->contact_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($contactsByDepartment[$selectedDepartmentId] ?? collect()) as $contact)
                        <option value="{{ $contact['id'] }}" {{ old('contact_id', $call->contact_id ?? '') == $contact['id'] ? 'selected' : '' }}>
                            {{ $contact['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label for="crm_company_id">CRM Company</label>
            <select class="form-control" id="crm_company_id" name="crm_company_id"
                data-items='@json($crmCompaniesByDepartment)'
                data-selected="{{ old('crm_company_id', $call->crm_company_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($crmCompaniesByDepartment[$selectedDepartmentId] ?? collect()) as $crmCompany)
                        <option value="{{ $crmCompany['id'] }}" {{ old('crm_company_id', $call->crm_company_id ?? '') == $crmCompany['id'] ? 'selected' : '' }}>
                            {{ $crmCompany['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label for="deal_id">Deal</label>
            <select class="form-control" id="deal_id" name="deal_id"
                data-items='@json($dealsByDepartment)'
                data-selected="{{ old('deal_id', $call->deal_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($dealsByDepartment[$selectedDepartmentId] ?? collect()) as $deal)
                        <option value="{{ $deal['id'] }}" {{ old('deal_id', $call->deal_id ?? '') == $deal['id'] ? 'selected' : '' }}>
                            {{ $deal['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label for="ticket_id">Ticket</label>
            <select class="form-control" id="ticket_id" name="ticket_id"
                data-items='@json($ticketsByDepartment)'
                data-selected="{{ old('ticket_id', $call->ticket_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($ticketsByDepartment[$selectedDepartmentId] ?? collect()) as $ticket)
                        <option value="{{ $ticket['id'] }}" {{ old('ticket_id', $call->ticket_id ?? '') == $ticket['id'] ? 'selected' : '' }}>
                            {{ $ticket['name'] }}
                        </option>
                    @endforeach
                @endif
            </select>
        </div>
    </div>
</div>

<div class="form-group">
    <label for="notes">Notes</label>
    <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $call->notes ?? '') }}</textarea>
</div>

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
<script>
$(document).ready(function() {
    ['#contact_id', '#crm_company_id', '#deal_id', '#ticket_id'].forEach((selector) => {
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

