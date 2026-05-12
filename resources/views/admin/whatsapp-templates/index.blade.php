@extends('layouts.master')

@section('title', 'WhatsApp Templates')

@section('content')
<!-- Header Section -->
<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title mb-1">WhatsApp Templates</h4>
        <p class="text-muted mb-0">Manage WhatsApp message templates from Chatwoot</p>
    </div>
    <div class="col-md-6 text-md-end mb-3">
        <form action="{{ route('crm.whatsapp-templates.sync') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm" id="syncBtn">
                <i class="mdi mdi-sync me-2"></i> Sync WhatsApp Templates
            </button>
        </form>
    </div>
</div>

<!-- Success/Error Messages -->
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

@if(session('warning'))
<div class="alert alert-warning alert-dismissible fade show" role="alert">
    <i class="mdi mdi-alert me-2"></i>{{ session('warning') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    @if(session('sync_errors'))
    <hr>
    <strong>Errors encountered:</strong>
    <ul class="mb-0 mt-2">
        @foreach(session('sync_errors') as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
    @endif
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

<!-- Statistics Cards -->
<div class="row mb-4 g-3">
    <div class="col-12 col-md-6 col-lg-3">
        <div class="card bg-primary text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Total Templates</h6>
                        <h3 class="mb-0">{{ $stats['total'] ?? 0 }}</h3>
                    </div>
                    <i class="mdi mdi-message-text fs-1 opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card bg-success text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Approved</h6>
                        <h3 class="mb-0">{{ $stats['approved'] ?? 0 }}</h3>
                    </div>
                    <i class="mdi mdi-check-circle fs-1 opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card bg-info text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Categories</h6>
                        <h3 class="mb-0">{{ $categories->count() }}</h3>
                    </div>
                    <i class="mdi mdi-tag-multiple fs-1 opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card bg-warning text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">WhatsApp Channels</h6>
                        <h3 class="mb-0">{{ $whatsappChannels->count() }}</h3>
                    </div>
                    <i class="mdi mdi-whatsapp fs-1 opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Search and Filter Form -->
<div class="card border-0  mb-4">
    <div class="card-body">
        <h6 class="card-title mb-3">
            <i class="mdi mdi-filter me-2 text-primary"></i>
            Search & Filter
        </h6>
        <form method="GET" action="{{ route('crm.whatsapp-templates.index') }}">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" class="form-control form-control-sm" id="search" name="search"
                            value="{{ request('search') }}" placeholder="Search templates...">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <div class="">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select form-select-sm" id="category" name="category">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                            <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                                {{ $category }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <div class="">
                        <label for="language" class="form-label">Language</label>
                        <select class="form-select form-select-sm" id="language" name="language">
                            <option value="">All Languages</option>
                            @foreach($languages as $language)
                            <option value="{{ $language }}" {{ request('language') == $language ? 'selected' : '' }}>
                                {{ $language }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <div class="">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select form-select-sm" id="status" name="status">
                            @foreach($statuses as $status)
                            <option value="{{ $status }}"
                                {{ request('status', 'APPROVED') == $status ? 'selected' : '' }}>
                                {{ $status }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-12">
                    <div class="">
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-magnify me-1"></i> Search
                            </button>
                            <a href="{{ route('crm.whatsapp-templates.index') }}"
                                class="btn btn-outline-secondary btn-sm">
                                <i class="mdi mdi-refresh me-1"></i> Clear
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Templates Table -->
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th class="text-center" style="width: 50px;">Sr No.</th>
                <th style="width: 200px;">Template Name</th>
                <th style="width: 120px;">Category</th>
                <th style="width: 80px;">Language</th>
                <th style="width: 90px;">Status</th>
                <th style="width: 350px;">Message Preview</th>
                <th style="width: 180px;" class="text-center text-md-start">Inbox</th>
                <th class="text-center" style="width: 100px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($templates as $template)
            <tr>
                <td class="text-center">{{ $loop->iteration + ($templates->currentPage() - 1) * $templates->perPage() }}
                </td>
                <td>
                    <div class="d-flex flex-column">
                        <strong>{{ $template->name }}</strong>
                        <small class="text-muted mt-1">ID: {{ $template->template_id }}</small>
                    </div>
                </td>
                <td>
                    <span
                        class="badge bg-{{ $template->category === 'UTILITY' ? 'primary' : ($template->category === 'MARKETING' ? 'success' : 'secondary') }}">
                        {{ $template->category }}
                    </span>
                    @if($template->sub_category)
                    <br><small class="text-muted">{{ $template->sub_category }}</small>
                    @endif
                </td>
                <td>
                    <span class="badge bg-info">{{ $template->language }}</span>
                </td>
                <td>
                    <span
                        class="badge bg-{{ $template->status === 'APPROVED' ? 'success' : ($template->status === 'PENDING' ? 'warning' : 'danger') }}">
                        {{ $template->status }}
                    </span>
                </td>
                <td>
                    <div class="template-preview">
                        <div class="message-bubble" data-full-text="{{ $template->body_text }}">
                            <div class="message-text">
                                <span class="message-short">{{ Str::limit(trim($template->body_text), 120) }}</span>
                                <span class="message-full" style="display: none;">{{ trim($template->body_text) }}</span>
                                @if(strlen($template->body_text) > 120)
                                <button class="btn-expand" onclick="toggleMessage(this)">
                                    <i class="mdi mdi-chevron-down"></i>
                                </button>
                                @endif
                            </div>
                            @if(count($template->parameters) > 0)
                            <div class="parameters-info">
                                <small class="text-primary">
                                    <i class="mdi mdi-code-braces me-1"></i>
                                    <strong>Params:</strong>
                                    {{ implode(', ', array_slice($template->parameters, 0, 3)) }}
                                    @if(count($template->parameters) > 3)
                                    <span class="text-muted">... +{{ count($template->parameters) - 3 }}</span>
                                    @endif
                                </small>
                            </div>
                            @endif
                        </div>
                    </div>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-whatsapp text-success me-2"></i>
                        <div>
                            <strong>{{ $template->inbox_name }}</strong>
                            @if($template->inboxChannel && $template->inboxChannel->phone_number)
                            <br><small class="text-muted mt-1">{{ $template->inboxChannel->phone_number }}</small>
                            @endif
                        </div>
                    </div>
                </td>
                <td class="text-center">
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="mdi mdi-dots-horizontal"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="{{ route('crm.whatsapp-templates.show', $template) }}">
                                    <i class="mdi mdi-eye me-2"></i>View
                                </a>
                            </li>
                            @can('delete follow-ups')
                            <li>
                                <hr class="dropdown-divider mr-0">
                            </li>
                            <li>
                                <form method="POST" action="{{ route('crm.whatsapp-templates.destroy', $template) }}"
                                    class="d-inline w-100"
                                    onsubmit="return confirm('Are you sure you want to delete this template?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="mdi mdi-delete me-2"></i>Delete
                                    </button>
                                </form>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center py-4">
                    <div class="text-muted">
                        <i class="mdi mdi-message-alert fs-1 mb-3 d-block"></i>
                        No WhatsApp templates found.
                        @can('edit follow-ups')
                        <br>
                        <form action="{{ route('crm.whatsapp-templates.sync') }}" method="POST" class="d-inline mt-3">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-sync me-2"></i> Sync Templates from Chatwoot
                            </button>
                        </form>
                        @endcan
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Pagination with filters preserved -->
@if($templates->hasPages())
<div>
    {{ $templates->appends(request()->query())->links('pagination::bootstrap-5') }}
</div>
@endif


@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Sync button loading state
    $('#syncBtn').on('click', function() {
        $(this).prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin me-2"></i> Syncing...');
        $(this).closest('form').submit();
    });

    // Add tooltip for truncated messages
    $('.message-text').each(function() {
        var $this = $(this);
        if ($this.text().length > 100) {
            $this.attr('title', $this.text());
            $this.attr('data-bs-toggle', 'tooltip');
        }
    });

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});

// Toggle message preview
function toggleMessage(button) {
    const messageText = button.parentElement;
    const shortText = messageText.querySelector('.message-short');
    const fullText = messageText.querySelector('.message-full');
    const icon = button.querySelector('i');

    if (shortText.style.display === 'none') {
        shortText.style.display = 'inline';
        fullText.style.display = 'none';
        icon.className = 'mdi mdi-chevron-down';
        button.title = 'Expand message';
    } else {
        shortText.style.display = 'none';
        fullText.style.display = 'inline';
        icon.className = 'mdi mdi-chevron-up';
        button.title = 'Collapse message';
    }
}
</script>
@endpush

@push('styles')
<style>
/* WhatsApp-style message preview */
.template-preview {
    font-size: 13px;
    line-height: 1.4;
}

.message-bubble {
    background: #dcf8c6;
    border-radius: 8px;
    padding: 8px 12px;
    margin: 0;
    position: relative;
    box-shadow: 0 1px 1px rgba(0, 0, 0, 0.1);
    max-width: 100%;
    word-wrap: break-word;
    display: inline-block;
}

.message-bubble::after {
    content: '';
    position: absolute;
    right: -6px;
    bottom: 6px;
    width: 0;
    height: 0;
    border-left: 8px solid #dcf8c6;
    border-top: 4px solid transparent;
    border-bottom: 4px solid transparent;
    filter: drop-shadow(1px 0px 1px rgba(0, 0, 0, 0.05));
}

.message-text {
    color: #303030;
    font-weight: 400;
    margin: 0;
    padding: 0;
    word-break: break-word;
    white-space: pre-line;
    line-height: 1.5;
    font-size: 13px;
}

.parameters-info {
    background: rgba(255, 255, 255, 0.6);
    border-radius: 6px;
    padding: 5px 8px;
    font-size: 11px;
    margin-top: 6px;
    border: 1px solid rgba(0, 0, 0, 0.08);
    display: inline-block;
}

/* Table improvements */
.table> :not(caption)>*>* {
    padding: 12px 8px;
    vertical-align: middle;
}

.table td {
    border-bottom: 1px solid #e9ecef !important;
}

.table thead th {
    border-bottom: 2px solid #dee2e6 !important;
    background-color: #f8f9fa !important;
}

/* Responsive table improvements */
@media (max-width: 768px) {
    .template-preview {
        font-size: 12px;
    }

    .message-bubble {
        padding: 8px 10px;
    }

    .parameters-info {
        font-size: 10px;
        padding: 3px 5px;
    }
}

/* Badge improvements */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.4rem 0.7rem;
}

/* Hover effects */
.table-hover tbody tr:hover {
    background-color: rgba(0, 0, 0, .02);
}

.table-hover tbody tr:hover .message-bubble {
    transform: scale(1.02);
    transition: transform 0.2s ease;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
}

/* Expand/Collapse button */
.btn-expand {
    background: rgba(255, 255, 255, 0.5);
    border: 1px solid rgba(0, 0, 0, 0.1);
    color: #666;
    padding: 2px 6px;
    margin-left: 6px;
    border-radius: 50%;
    font-size: 18px;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    vertical-align: middle;
    width: 24px;
    height: 24px;
}

.btn-expand i {
    font-size: 18px !important;
    line-height: 1;
    display: block;
}

.btn-expand:hover {
    background-color: rgba(255, 255, 255, 0.8);
    border-color: rgba(0, 0, 0, 0.2);
    color: #333;
    transform: scale(1.1);
}

.btn-expand:focus {
    outline: none;
    box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
}

/* Message text improvements */
.message-short,
.message-full {
    line-height: 1.5;
    display: inline;
}

/* Improved parameters display */
.parameters-info strong {
    font-weight: 600;
}

/* Ensure proper spacing */
.message-bubble .message-text {
    display: block;
}

.message-bubble .parameters-info {
    display: block;
}
</style>
@endpush
