@extends('layouts.master')

@section('title', 'Assign WhatsApp Templates to Follow-ups')

@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="mdi mdi-whatsapp text-success me-2"></i>
                        Assign WhatsApp Templates to Follow-ups
                    </h4>
                    <div class="card-tools">
                        <a href="{{ route('crm.whatsapp-templates.index') }}" class="btn-secondary btn">
                            <i class="mdi mdi-arrow-left"></i> Back to Templates
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Info Alert -->
                    <div class="alert alert-info mb-4">
                        <i class="mdi mdi-information me-2"></i>
                        <strong>Assign templates to follow-up orders:</strong>
                        For each follow-up order (1-8), select which templates should be used and set their priority.
                        The system will automatically use these templates for WhatsApp conversations.
                    </div>

                    <!-- Success/Error Messages -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('crm.whatsapp-templates.update-followups') }}">
                        @csrf

                        @if($templates->isEmpty())
                            <div class="text-center py-5">
                                <i class="mdi mdi-message-alert display-1 text-muted"></i>
                                <h4>No Approved Templates Found</h4>
                                <p class="text-muted">Sync templates from Chatwoot first.</p>
                                <a href="{{ route('crm.whatsapp-templates.index') }}" class="btn btn-primary">
                                    Go to Templates
                                </a>
                            </div>
                        @else
                            <!-- Follow-up Order Cards -->
                            <div class="row">
                                @for($orderNum = 1; $orderNum <= 8; $orderNum++)
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="card h-100">
                                            <div class="card-header bg-primary text-white">
                                                <h5 class="card-title mb-0 text-white">
                                                    <i class="mdi mdi-numeric-{{ $orderNum }}-circle me-2"></i>
                                                    Follow-up {{ $orderNum }}
                                                </h5>
                                            </div>
                                            <div class="card-body">
                                                @foreach($templates->groupBy('inbox_name') as $inboxName => $inboxTemplates)
                                                    <div class="mb-3">
                                                        <h6 class="text-success">
                                                            <i class="mdi mdi-whatsapp me-1"></i>
                                                            {{ $inboxName }}
                                                        </h6>

                                                        @php
                                                            $assignedTemplate = $inboxTemplates->where("followup{$orderNum}_enabled", true)->first();
                                                        @endphp

                                                        <div class="template-assignment mb-2">
                                                            <label class="form-label">Primary Template:</label>
                                                            <select class="form-select"
                                                                    name="followup_assignments[{{ $orderNum }}][{{ $inboxTemplates->first()->inbox_id }}][primary]">
                                                                <option value="">-- Select Template --</option>
                                                                @foreach($inboxTemplates as $template)
                                                                    <option value="{{ $template->id }}"
                                                                            {{ $assignedTemplate && $assignedTemplate->id == $template->id ? 'selected' : '' }}
                                                                            data-preview="{{ Str::limit($template->body_text, 50) }}">
                                                                        {{ $template->name }} ({{ $template->category }})
                                                                    </option>
                                                                @endforeach
                                                            </select>
                                                        </div>

                                                        <!-- Priority Setting (will be shown/hidden by JS) -->
                                                        <div class="priority-setting mb-2" @if($assignedTemplate) style="display: block;" @else style="display: none;" @endif>
                                                            @if($assignedTemplate)
                                                                <label class="form-label">Priority:</label>
                                                                <input type="number" class="form-control"
                                                                       name="template_priority[{{ $assignedTemplate->id }}]"
                                                                       value="{{ $assignedTemplate->followup_priority ?? 1 }}"
                                                                       min="1" max="100" style="width: 80px;">
                                                            @endif
                                                        </div>

                                                        <!-- Template Preview (will be shown/hidden by JS) -->
                                                        <div class="template-preview" @if($assignedTemplate) style="display: block;" @else style="display: none;" @endif>
                                                            @if($assignedTemplate)
                                                                <small class="text-muted">
                                                                    <strong>Preview:</strong><br>
                                                                    {{ Str::limit($assignedTemplate->body_text, 80) }}
                                                                </small>
                                                                @if($assignedTemplate->usage_count > 0)
                                                                    <br><span class="badge bg-info mt-1">{{ $assignedTemplate->usage_count }}x used</span>
                                                                @endif
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <hr>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endfor
                            </div>

                            <div class="mt-4">
                                <div class="row">
                                    <div class="col-md-6">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="mdi mdi-content-save me-2"></i>
                                            Save Assignments
                                        </button>
                                    </div>
                                    <div class="col-md-6 text-end">
                                        <div class="legend">
                                            <small class="text-muted">
                                                <strong>Legend:</strong>
                                                FU1-8 = Follow-up 1-8 | Lower priority = Higher preference
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Template selection preview
    $('select[name*="followup_assignments"]').change(function() {
        const selectedOption = $(this).find('option:selected');
        const card = $(this).closest('.card-body');
        const previewDiv = card.find('.template-preview');
        const priorityDiv = card.find('.priority-setting');

        if ($(this).val()) {
            const preview = selectedOption.data('preview');
            const templateId = selectedOption.val();

            // Show preview
            if (preview) {
                previewDiv.html(`
                    <small class="text-muted">
                        <strong>Preview:</strong><br>
                        ${preview}
                    </small>
                `);
                previewDiv.show();
            }

            // Show priority input
            priorityDiv.html(`
                <label class="form-label">Priority:</label>
                <input type="number" class="form-control"
                       name="template_priority[${templateId}]"
                       value="1" min="1" max="100" style="width: 80px;">
            `);
            priorityDiv.show();
        } else {
            previewDiv.hide();
            priorityDiv.hide();
        }
    });

    // Save button loading state
    $('form').on('submit', function() {
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin me-2"></i>Saving...');
    });

    // Initialize existing previews
    $('select[name*="followup_assignments"]').each(function() {
        if ($(this).val()) {
            $(this).trigger('change');
        }
    });
});
</script>
@endpush

@push('styles')
<style>
.card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.card-header.bg-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%) !important;
}

.template-assignment {
    margin-bottom: 1rem;
}

.template-preview {
    background: #f8f9fa;
    padding: 10px;
    border-radius: 6px;
    border-left: 4px solid #28a745;
    font-size: 12px;
    line-height: 1.4;
    display: none;
}

.priority-setting {
    display: none;
}

.form-select, .form-control {
    font-size: 0.875rem;
}

.inbox-section {
    border-bottom: 1px solid #e9ecef;
    padding-bottom: 1rem;
    margin-bottom: 1rem;
}

.inbox-section:last-child {
    border-bottom: none;
    margin-bottom: 0;
}

.legend {
    font-style: italic;
    color: #6c757d;
}

/* Custom scrollbar for cards */
.card-body {
    max-height: 400px;
    overflow-y: auto;
}

.card-body::-webkit-scrollbar {
    width: 4px;
}

.card-body::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.card-body::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 2px;
}

.card-body::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .col-md-6.col-lg-4 {
        margin-bottom: 1rem;
    }

    .card-body {
        max-height: none;
    }
}
</style>
@endpush
