@include('crm.hubspot._dependent_selects_script')
@push('scripts')
<script>
$(document).ready(function() {
    const $departmentSelect = $('#department_id');

    window.hubspotSetupDependentSelect({
        parentSelector: '#company_id',
        childSelector: '#department_id',
        itemsByParent: $departmentSelect.data('departments') || {},
        placeholder: 'Select Department',
        helpSelector: '#department_help',
        helpEmpty: 'Select a company first to see available departments',
        helpNoItems: 'No departments available for this company',
        helpHasItems: 'Select a department from this company',
        selectedId: $departmentSelect.data('selected-department') || '',
        triggerChange: true,
    });
});
</script>
@endpush

