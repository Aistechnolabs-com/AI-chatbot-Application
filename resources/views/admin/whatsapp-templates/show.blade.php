@extends('layouts.master')

@section('title', 'WhatsApp Template: ' . $template->name)

@section('content')
<div class="row align-items-center">
    <div class="col-md-5 mb-3">
        <h4 class="card-title">{{ $template->name }}</h4>
    </div>
    <div class="col-md-7 mb-3">
        <div class="d-flex gap-3 justify-content-md-end flex-wrap">
            @can('delete follow-ups')
            <form method="POST" action="{{ route('crm.whatsapp-templates.destroy', $template) }}" class="d-inline"
                onsubmit="return confirm('Are you sure you want to delete this template?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn">
                    <i class="mdi mdi-delete"></i> Delete
                </button>
            </form>
            @endcan
            <a href="{{ route('crm.whatsapp-templates.index') }}" class="btn btn-secondary">
                <i class="mdi mdi-arrow-left"></i> Back to Templates
            </a>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
        <h5>Template Information</h5>
        <table class="table table-borderless">
            <tr>
                <td width="150"><strong>Template ID:</strong></td>
                <td>{{ $template->template_id }}</td>
            </tr>
            <tr>
                <td><strong>Name:</strong></td>
                <td>{{ $template->name }}</td>
            </tr>
            <tr>
                <td><strong>Status:</strong></td>
                <td>
                    <span
                        class="badge bg-{{ $template->status === 'APPROVED' ? 'success' : ($template->status === 'PENDING' ? 'warning' : 'danger') }}">
                        {{ $template->status }}
                    </span>
                </td>
            </tr>
            <tr>
                <td><strong>Category:</strong></td>
                <td>
                    <span
                        class="badge bg-{{ $template->category === 'UTILITY' ? 'primary' : ($template->category === 'MARKETING' ? 'success' : 'secondary') }}">
                        {{ $template->category }}
                    </span>
                    @if($template->sub_category)
                    <span class="badge bg-light text-dark ms-1">{{ $template->sub_category }}</span>
                    @endif
                </td>
            </tr>
            <tr>
                <td><strong>Language:</strong></td>
                <td><span class="badge bg-info">{{ $template->language }}</span></td>
            </tr>
            <tr>
                <td><strong>Parameter Format:</strong></td>
                <td>{{ $template->parameter_format ?? 'N/A' }}</td>
            </tr>
            @if($template->previous_category)
            <tr>
                <td><strong>Previous Category:</strong></td>
                <td>{{ $template->previous_category }}</td>
            </tr>
            @endif
            <tr>
                <td><strong>Created At:</strong></td>
                <td>{{ $template->created_at->format('M d, Y H:i') }}</td>
            </tr>
            <tr>
                <td><strong>Updated At:</strong></td>
                <td>{{ $template->updated_at->format('M d, Y H:i') }}</td>
            </tr>
        </table>

        <!-- Template Components -->
        <h5 class="mt-4">Template Components</h5>
        @foreach($template->components as $component)
        <div class="card border mb-3">
            <div class="card-header bg-light">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-dark">{{ $component['type'] }}</span>
                    @if(isset($component['format']))
                    <small class="text-muted">Format: {{ $component['format'] }}</small>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="component-text">
                    {{ $component['text'] ?? 'No text content' }}
                </div>
                @if(isset($component['example']))
                <div class="mt-2">
                    <small class="text-muted"><strong>Example Parameters:</strong></small>
                    @if(isset($component['example']['body_text_named_params']))
                    <ul class="list-unstyled mb-0 mt-1">
                        @foreach($component['example']['body_text_named_params'] as $param)
                        <li><code>{{ $param['param_name'] }}</code>: {{ $param['example'] }}</li>
                        @endforeach
                    </ul>
                    @endif
                </div>
                @endif
            </div>
        </div>
        @endforeach

        <!-- Message Preview -->
        <h5 class="mt-4">Message Preview</h5>
        <div class="card border">
            <div class="card-body bg-light">
                <div class="message-content">
                    {{ $template->body_text }}
                </div>
                @if(count($template->parameters) > 0)
                <div class="mt-3">
                    <small class="text-muted"><strong>Required Parameters:</strong></small>
                    <div class="mt-1">
                        @foreach($template->parameters as $param)
                        <span class="badge bg-secondary me-1">{{ $param }}</span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Parameter Testing -->
        @if(count($template->parameters) > 0)
        <h5 class="mt-4">Test Template with Parameters</h5>
        <div class="card border">
            <div class="card-body">
                <form id="previewForm">
                    <input type="hidden" name="template_id" value="{{ $template->id }}">
                    <div class="row">
                        @foreach($template->parameters as $param)
                        <div class="col-md-6 mb-3">
                            <label for="param_{{ $param }}" class="form-label">{{ $param }}</label>
                            <input type="text" class="form-control" id="param_{{ $param }}"
                                name="parameters[{{ $param }}]" placeholder="Enter {{ $param }}">
                        </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-primary" onclick="previewTemplate()">
                        <i class="mdi mdi-eye me-1"></i> Preview with Parameters
                    </button>
                </form>

                <div id="previewResult" class="mt-3" style="display: none;">
                    <h6>Preview Result:</h6>
                    <div class="card bg-light">
                        <div class="card-body">
                            <div id="previewText"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
        </div>
        </div>
    </div>

    <!-- Sidebar Information -->
    <div class="col-xl-4">
        <div class="card">
        <div class="card-body">
        @if($template->inboxChannel)
        <h5>Inbox Information</h5>
        <table class="table table-borderless">
            <tr>
                <td width="120"><strong>Inbox Name:</strong></td>
                <td>{{ $template->inbox_name }}</td>
            </tr>
            <tr>
                <td><strong>Channel Type:</strong></td>
                <td>
                    <i class="mdi mdi-whatsapp text-success me-2"></i>
                    {{ $template->inboxChannel->channel_type_display }}
                </td>
            </tr>
            @if($template->inboxChannel->phone_number)
            <tr>
                <td><strong>Phone Number:</strong></td>
                <td>{{ $template->inboxChannel->phone_number }}</td>
            </tr>
            @endif
            @if($template->inboxChannel->provider)
            <tr>
                <td><strong>Provider:</strong></td>
                <td>{{ $template->inboxChannel->provider }}</td>
            </tr>
            @endif
            <tr>
                <td><strong>Timezone:</strong></td>
                <td>{{ $template->inboxChannel->timezone ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td><strong>Working Hours:</strong></td>
                <td>
                    <span
                        class="badge bg-{{ $template->inboxChannel->working_hours_enabled ? 'success' : 'secondary' }}">
                        {{ $template->inboxChannel->working_hours_enabled ? 'Enabled' : 'Disabled' }}
                    </span>
                </td>
            </tr>
        </table>
        @endif

        <!-- Quick Actions -->
        <h5 class="mt-4">Quick Actions</h5>
        <div class="d-grid gap-2">
            <a href="{{ route('crm.whatsapp-templates.index') }}" class="btn btn-outline-primary">
                <i class="mdi mdi-format-list-bulleted me-2"></i> View All Templates
            </a>
            <form action="{{ route('crm.whatsapp-templates.sync') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-success w-100">
                    <i class="mdi mdi-sync me-2"></i> Sync Templates
                </button>
            </form>
        </div>
        </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function previewTemplate() {
    const form = document.getElementById('previewForm');
    const formData = new FormData(form);

    // Convert FormData to object
    const data = {};
    for (let [key, value] of formData.entries()) {
        if (key === 'template_id') {
            data[key] = value;
        } else if (key.startsWith('parameters[')) {
            if (!data.parameters) data.parameters = {};
            const paramName = key.match(/parameters\[(.+)\]/)[1];
            data.parameters[paramName] = value;
        }
    }

    $.ajax({
        url: '{{ route("crm.whatsapp-templates.preview") }}',
        method: 'POST',
        data: {
            ...data,
            _token: '{{ csrf_token() }}'
        },
        success: function(response) {
            document.getElementById('previewText').textContent = response.preview;
            document.getElementById('previewResult').style.display = 'block';
        },
        error: function(xhr) {
            alert('Error previewing template: ' + (xhr.responseJSON?.error || 'Unknown error'));
        }
    });
}
</script>
@endpush

@push('styles')
<style>
.component-text {
    font-family: monospace;
    background-color: #f8f9fa;
    padding: 0.5rem;
    border-radius: 0.25rem;
}

.message-content {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    line-height: 1.4;
}
</style>
@endpush