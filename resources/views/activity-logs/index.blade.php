@extends('layouts.master')

@section('title', $moduleName . ' Activity Logs')

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    .activity-log-card {
        transition: all 0.2s ease;
    }
    .activity-log-card:hover {
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
    }
    .badge-action {
        font-size: 0.75rem;
        padding: 0.35em 0.65em;
    }
    .text-truncate-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .filter-section {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 0.5rem;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
        border: 1px solid #dee2e6;
    }
    .filter-section .form-label {
        font-size: 0.85rem;
        margin-bottom: 0.4rem;
        color: #495057;
    }
    .filter-section .form-control,
    .filter-section .form-select {
        font-size: 0.9rem;
    }
    .export-btn-group .btn {
        padding: 0.5rem 1rem;
    }
    .table-responsive {
        border-radius: 0.5rem;
        overflow: hidden;
    }
    .table thead th {
        background-color: #343a40;
        color: #fff;
        font-weight: 500;
        border: none;
        padding: 1rem 0.75rem;
    }
    .table tbody td {
        vertical-align: middle;
        padding: 0.75rem;
    }
    .table tbody tr:hover {
        background-color: rgba(0, 123, 255, 0.05);
    }
    .user-avatar-sm {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background-color: #17a2b8;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 500;
        font-size: 0.8rem;
    }
    .changes-preview {
        font-size: 0.85rem;
        color: #6c757d;
        max-width: 300px;
    }

    /* Cleanup Button - Important for specificity */
    .btn.cleanup-btn,
    button.cleanup-btn {
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%) !important;
        border: none !important;
        color: #fff !important;
    }
    .btn.cleanup-btn:hover,
    button.cleanup-btn:hover {
        background: linear-gradient(135deg, #c82333 0%, #bd2130 100%) !important;
        color: #fff !important;
    }

    /* Select2 Styling */
    .select2-container {
        width: 100% !important;
    }
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 38px;
        border-radius: 0.375rem;
        border: 1px solid #ced4da;
        background-color: #fff;
    }
    .select2-container--bootstrap-5 .select2-selection--single {
        padding: 0.375rem 0.75rem;
        padding-right: 2rem;
    }
    .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
        line-height: 1.5;
        padding-left: 0;
        color: #212529;
    }
    .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    .select2-container--bootstrap-5.select2-container--open .select2-selection {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }
    .select2-dropdown {
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }
    .select2-results__option--highlighted {
        background-color: #0d6efd !important;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
        padding: 0.375rem 0.75rem;
    }

    /* Active Filters Badges */
    .active-filters-row {
        background-color: rgba(255, 255, 255, 0.5);
        border-radius: 0.375rem;
        padding: 0.5rem 0.75rem;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1">
                        <i class="mdi mdi-history text-primary me-2"></i>
                        {{ $moduleName }} Activity Logs
                    </h4>
                    <p class="text-muted mb-0">Track all changes and actions for {{ strtolower($moduleName) }}</p>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-2 mt-md-0">
                    @can('export activity logs')
                    <div class="btn-group export-btn-group">
                        <a href="{{ route('activity-logs.export.csv', ['module' => $module, 'date_from' => request('date_from'), 'date_to' => request('date_to'), 'action' => request('action'), 'user_id' => request('user_id'), 'entity_search' => request('entity_search')]) }}"
                           class="btn btn-outline-success">
                            <i class="mdi mdi-file-excel me-1"></i> CSV
                        </a>
                        <a href="{{ route('activity-logs.export.pdf', ['module' => $module, 'date_from' => request('date_from'), 'date_to' => request('date_to'), 'action' => request('action'), 'user_id' => request('user_id'), 'entity_search' => request('entity_search')]) }}"
                           class="btn btn-outline-danger">
                            <i class="mdi mdi-file-pdf-box me-1"></i> PDF
                        </a>
                    </div>
                    @endcan

                    @role('super_admin')
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#cleanupModal">
                        <i class="mdi mdi-delete-sweep me-1"></i> Cleanup Old Logs
                    </button>
                    @endrole
                </div>
            </div>
        </div>
    </div>

    <!-- Filters Section -->
    <div class="filter-section">
        <form action="{{ route('activity-logs.' . $module . '.index') }}" method="GET">
            <!-- Row 1: Date Range and Action Type -->
            <div class="row g-3 mb-3">
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <label for="date_from" class="form-label fw-semibold">
                        <i class="mdi mdi-calendar-start me-1"></i>From Date
                    </label>
                    <input type="date" class="form-control" id="date_from" name="date_from"
                           value="{{ request('date_from') }}">
                </div>
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <label for="date_to" class="form-label fw-semibold">
                        <i class="mdi mdi-calendar-end me-1"></i>To Date
                    </label>
                    <input type="date" class="form-control" id="date_to" name="date_to"
                           value="{{ request('date_to') }}">
                </div>
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <label for="action" class="form-label fw-semibold">
                        <i class="mdi mdi-lightning-bolt me-1"></i>Action Type
                    </label>
                    <select class="form-select" id="action" name="action">
                        <option value="">All Actions</option>
                        @foreach($actions as $actionKey => $actionLabel)
                            <option value="{{ $actionKey }}" {{ request('action') == $actionKey ? 'selected' : '' }}>
                                {{ $actionLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-xl-3 col-lg-4 col-md-6">
                    <label for="user_id" class="form-label fw-semibold">
                        <i class="mdi mdi-account me-1"></i>Performed By
                    </label>
                    <select class="form-select select2-user" id="user_id" name="user_id">
                        <option value="">All Users</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Row 2: Entity Search and Action Buttons -->
            <div class="row g-3 align-items-end">
                <div class="col-xl-4 col-lg-5 col-md-6">
                    <label for="entity_search" class="form-label fw-semibold">
                        <i class="mdi mdi-magnify me-1"></i>Entity Search
                    </label>
                    <input type="text" class="form-control" id="entity_search" name="entity_search"
                           value="{{ request('entity_search') }}" placeholder="Search by entity name...">
                </div>
                <div class="col-xl-4 col-lg-4 col-md-6">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="mdi mdi-filter me-1"></i> Apply Filters
                        </button>
                        <a href="{{ route('activity-logs.' . $module . '.index') }}" class="btn btn-outline-secondary" title="Reset All Filters">
                            <i class="mdi mdi-refresh me-1"></i> Reset
                        </a>
                    </div>
                </div>
            </div>

            <!-- Active Filters Display -->
            @if(request()->anyFilled(['date_from', 'date_to', 'action', 'user_id', 'entity_search']))
            <div class="mt-3 pt-3 border-top">
                <div class="active-filters-row d-flex flex-wrap align-items-center gap-2">
                    <small class="text-muted"><i class="mdi mdi-filter-check me-1"></i>Active Filters:</small>
                    @if(request('date_from'))
                        <span class="badge bg-info">From: {{ request('date_from') }}</span>
                    @endif
                    @if(request('date_to'))
                        <span class="badge bg-info">To: {{ request('date_to') }}</span>
                    @endif
                    @if(request('action'))
                        <span class="badge bg-primary">Action: {{ $actions[request('action')] ?? request('action') }}</span>
                    @endif
                    @if(request('user_id'))
                        <span class="badge bg-secondary">User: {{ $users->firstWhere('id', request('user_id'))?->name ?? request('user_id') }}</span>
                    @endif
                    @if(request('entity_search'))
                        <span class="badge bg-warning text-dark">Search: "{{ request('entity_search') }}"</span>
                    @endif
                </div>
            </div>
            @endif
        </form>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <!-- Activity Logs Table -->
    <div class="card shadow-sm">
        <div class="card-body p-0">
            @if($logs->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width: 160px;">Date/Time</th>
                            <th style="width: 180px;">User</th>
                            <th style="width: 100px;">Action</th>
                            <th>Entity</th>
                            <th>Changes</th>
                            <th style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($logs as $log)
                        <tr class="activity-log-card">
                            <td>
                                <div class="d-flex flex-column">
                                    <span class="fw-semibold">{{ $log->created_at->setTimezone('Asia/Kolkata')->format('M d, Y') }}</span>
                                    <small class="text-muted">{{ $log->created_at->setTimezone('Asia/Kolkata')->format('h:i A') }} IST</small>
                                </div>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar-sm me-2">
                                        {{ strtoupper(substr($log->user_name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="fw-semibold">{{ $log->user_name }}</div>
                                        @if($log->user_role)
                                        <small class="text-muted">{{ ucfirst(str_replace('_', ' ', $log->user_role)) }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $log->getActionBadgeClass() }} badge-action">
                                    {{ \App\Models\ActivityLog::getActionLabel($log->action) }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $log->entity_name ?? 'N/A' }}</div>
                                @if($log->entity_id)
                                <small class="text-muted">ID: {{ $log->entity_id }}</small>
                                @endif
                            </td>
                            <td>
                                <div class="changes-preview text-truncate-2">
                                    {{ $log->getChangesSummary() }}
                                </div>
                            </td>
                            <td>
                                <a href="{{ route('activity-logs.show', $log->id) }}"
                                   class="btn btn-sm btn-outline-info" title="View Details">
                                    <i class="mdi mdi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

             <!-- Pagination -->
                @if ($logs->hasPages())
                <div class="mt-0">
                    {{ $logs->withQueryString()->links('pagination::bootstrap-5') }}
                </div>
                @endif
            @else
            <div class="text-center py-5">
                <i class="mdi mdi-file-document-outline text-muted" style="font-size: 4rem;"></i>
                <h5 class="text-muted mt-3">No activity logs found</h5>
                <p class="text-muted">There are no activity logs for this module yet, or no logs match your filter criteria.</p>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Cleanup Confirmation Modal -->
@role('super_admin')
<div class="modal fade" id="cleanupModal" tabindex="-1" aria-labelledby="cleanupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="cleanupModalLabel">
                    <i class="mdi mdi-delete-sweep me-2"></i>Cleanup Old Activity Logs
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <i class="mdi mdi-alert-circle-outline text-warning" style="font-size: 4rem;"></i>
                </div>
                <p class="text-center">Are you sure you want to delete all activity logs older than <strong>2 months</strong>?</p>
                <p class="text-center text-muted mb-0">
                    <small>This action cannot be undone. All activity logs across all modules older than 60 days will be permanently deleted.</small>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form action="{{ route('activity-logs.cleanup') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="mdi mdi-delete me-1"></i>Yes, Delete Old Logs
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endrole
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2 for User dropdown with search
    $('.select2-user').select2({
        theme: 'bootstrap-5',
        placeholder: 'All Users',
        allowClear: true,
        width: '100%'
    });

    // Initialize Select2 for Action dropdown
    $('#action').select2({
        theme: 'bootstrap-5',
        placeholder: 'All Actions',
        allowClear: true,
        width: '100%',
        minimumResultsForSearch: Infinity // Disable search for action dropdown
    });
});
</script>
@endpush

