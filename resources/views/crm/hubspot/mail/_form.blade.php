@csrf

@php
    $selectedCompanyId = old('company_id', $thread->company_id ?? '');
    $selectedDepartmentId = old('department_id', $thread->department_id ?? '');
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
    'selectedOwnerId' => old('owner_id', $thread->owner_id ?? ''),
    'selectedDepartmentId' => $selectedDepartmentId,
])

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="subject">Subject</label>
            <input type="text" class="form-control" id="subject" name="subject"
                value="{{ old('subject', $thread->subject ?? '') }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label for="thread_key">Thread Key</label>
            <input type="text" class="form-control" id="thread_key" name="thread_key"
                value="{{ old('thread_key', $thread->thread_key ?? '') }}">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label for="last_message_at">Last Message At</label>
            <input type="datetime-local" class="form-control" id="last_message_at" name="last_message_at"
                value="{{ old('last_message_at', optional($thread->last_message_at ?? null)->format('Y-m-d\TH:i')) }}">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-3">
        <div class="form-group">
            <label for="contact_id">Contact</label>
            <select class="form-control" id="contact_id" name="contact_id"
                data-items='@json($contactsByDepartment)'
                data-selected="{{ old('contact_id', $thread->contact_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($contactsByDepartment[$selectedDepartmentId] ?? collect()) as $contact)
                        <option value="{{ $contact['id'] }}" {{ old('contact_id', $thread->contact_id ?? '') == $contact['id'] ? 'selected' : '' }}>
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
                data-selected="{{ old('crm_company_id', $thread->crm_company_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($crmCompaniesByDepartment[$selectedDepartmentId] ?? collect()) as $crmCompany)
                        <option value="{{ $crmCompany['id'] }}" {{ old('crm_company_id', $thread->crm_company_id ?? '') == $crmCompany['id'] ? 'selected' : '' }}>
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
                data-selected="{{ old('deal_id', $thread->deal_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($dealsByDepartment[$selectedDepartmentId] ?? collect()) as $deal)
                        <option value="{{ $deal['id'] }}" {{ old('deal_id', $thread->deal_id ?? '') == $deal['id'] ? 'selected' : '' }}>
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
                data-selected="{{ old('ticket_id', $thread->ticket_id ?? '') }}"
                {{ $selectedDepartmentId ? '' : 'disabled' }}>
                <option value="">Select</option>
                @if($selectedDepartmentId)
                    @foreach(($ticketsByDepartment[$selectedDepartmentId] ?? collect()) as $ticket)
                        <option value="{{ $ticket['id'] }}" {{ old('ticket_id', $thread->ticket_id ?? '') == $ticket['id'] ? 'selected' : '' }}>
                            {{ $ticket['name'] }}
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

