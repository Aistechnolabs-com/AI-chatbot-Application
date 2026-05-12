@extends('layouts.master')

@section('title', 'Activity Log Details')

@push('styles')
<style>
    .detail-card {
        border: none;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08);
    }
    .detail-header {
        background: linear-gradient(135deg, #343a40 0%, #495057 100%);
        color: white;
        border-radius: 0.5rem 0.5rem 0 0;
    }
    .info-label {
        font-weight: 600;
        color: #6c757d;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .info-value {
        font-size: 1rem;
        color: #212529;
    }
    .changes-table th {
        background-color: #f8f9fa;
        font-weight: 600;
        width: 30%;
    }
    .old-value {
        background-color: #ffebee;
        color: #c62828;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        word-break: break-word;
    }
    .new-value {
        background-color: #e8f5e9;
        color: #2e7d32;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        word-break: break-word;
    }
    .empty-value {
        color: #9e9e9e;
        font-style: italic;
    }
    .badge-lg {
        font-size: 0.9rem;
        padding: 0.5em 1em;
    }
    .user-avatar-lg {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background-color: #17a2b8;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 1.25rem;
    }
    .metadata-section {
        background-color: #f8f9fa;
        border-radius: 0.5rem;
        padding: 1rem;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row">
        <!-- Main Details Card -->
        <div class="col-lg-8">
            <div class="card detail-card mb-4">
                <div class="card-header detail-header py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="mdi mdi-file-document-outline me-2"></i>Activity Log Details
                        </h5>
                        <span class="badge {{ $activityLog->getActionBadgeClass() }} badge-lg">
                            {{ \App\Models\ActivityLog::getActionLabel($activityLog->action) }}
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Basic Info -->
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <div class="info-label mb-1">Module</div>
                            <div class="info-value">{{ $moduleName }}</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="info-label mb-1">Date & Time</div>
                            <div class="info-value">
                                {{ $activityLog->created_at->setTimezone('Asia/Kolkata')->format('M d, Y \a\t h:i:s A') }} (IST)
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="info-label mb-1">Entity</div>
                            <div class="info-value">
                                {{ $activityLog->entity_name ?? 'N/A' }}
                                @if($activityLog->entity_id)
                                <small class="text-muted">(ID: {{ $activityLog->entity_id }})</small>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="info-label mb-1">Entity Type</div>
                            <div class="info-value">
                                <code>{{ $activityLog->entity_type ?? 'N/A' }}</code>
                            </div>
                        </div>
                    </div>

                    @if($activityLog->description)
                    <div class="mb-4">
                        <div class="info-label mb-1">Description</div>
                        <div class="info-value">{{ $activityLog->description }}</div>
                    </div>
                    @endif

                    <!-- Changes Section -->
                    @php
                        $changes = $activityLog->getDetailedChanges();
                    @endphp

                    @if(!empty($changes))
                    <h6 class="mb-3 mt-4">
                        <i class="mdi mdi-delta me-1 text-primary"></i>
                        Changes Made ({{ count($changes) }} field{{ count($changes) > 1 ? 's' : '' }})
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-bordered changes-table mb-0">
                            <thead>
                                <tr>
                                    <th>Field</th>
                                    <th>Previous Value</th>
                                    <th>New Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($changes as $change)
                                <tr>
                                    <td class="fw-semibold">{{ $change['field_label'] }}</td>
                                    <td>
                                        @if($change['old_value'] === '(empty)')
                                        <span class="empty-value">{{ $change['old_value'] }}</span>
                                        @else
                                        <span class="old-value">{{ $change['old_value'] }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($change['new_value'] === '(empty)')
                                        <span class="empty-value">{{ $change['new_value'] }}</span>
                                        @else
                                        <span class="new-value">{{ $change['new_value'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @elseif($activityLog->action === 'created' && !empty($activityLog->new_values))
                    <h6 class="mb-3 mt-4">
                        <i class="mdi mdi-plus-circle me-1 text-success"></i>
                        Created With Values
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 30%;">Field</th>
                                    <th>Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($activityLog->new_values as $field => $value)
                                <tr>
                                    <td class="fw-semibold">{{ $activityLog->formatFieldName($field) }}</td>
                                    <td>
                                        @if(is_array($value))
                                        <code>{{ json_encode($value) }}</code>
                                        @elseif(is_null($value) || $value === '')
                                        <span class="empty-value">(empty)</span>
                                        @else
                                        {{ $value }}
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @elseif($activityLog->action === 'deleted' && !empty($activityLog->old_values))
                    <h6 class="mb-3 mt-4">
                        <i class="mdi mdi-minus-circle me-1 text-danger"></i>
                        Deleted Record Values
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 30%;">Field</th>
                                    <th>Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($activityLog->old_values as $field => $value)
                                <tr>
                                    <td class="fw-semibold">{{ $activityLog->formatFieldName($field) }}</td>
                                    <td>
                                        @if(is_array($value))
                                        <code>{{ json_encode($value) }}</code>
                                        @elseif(is_null($value) || $value === '')
                                        <span class="empty-value">(empty)</span>
                                        @else
                                        {{ $value }}
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center text-muted py-3">
                        <i class="mdi mdi-information-outline" style="font-size: 2rem;"></i>
                        <p class="mb-0 mt-2">No detailed change information available for this action.</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="col-lg-4">
            <!-- User Info Card -->
            <div class="card detail-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="mdi mdi-account me-1"></i>Performed By
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <div class="user-avatar-lg me-3">
                            {{ strtoupper(substr($activityLog->user_name, 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-semibold">{{ $activityLog->user_name }}</div>
                            @if($activityLog->user_role)
                            <span class="badge bg-secondary">
                                {{ ucfirst(str_replace('_', ' ', $activityLog->user_role)) }}
                            </span>
                            @endif
                        </div>
                    </div>
                    @if($activityLog->user_id && $activityLog->user)
                    <div class="text-muted small">
                        <i class="mdi mdi-email-outline me-1"></i>{{ $activityLog->user->email ?? 'N/A' }}
                    </div>
                    @endif
                </div>
            </div>

            <!-- Metadata Card -->
            <div class="card detail-card mb-4">
                <div class="card-header bg-light">
                    <h6 class="mb-0">
                        <i class="mdi mdi-information-outline me-1"></i>Metadata
                    </h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="info-label mb-1">IP Address</div>
                        <div class="info-value">
                            <code>{{ $activityLog->ip_address ?? 'N/A' }}</code>
                        </div>
                    </div>
                    @if($activityLog->user_agent)
                    <div class="mb-0">
                        <div class="info-label mb-1">User Agent</div>
                        <div class="info-value small text-muted" style="word-break: break-all;">
                            {{ Str::limit($activityLog->user_agent, 150) }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Actions Card -->
            <div class="card detail-card">
                <div class="card-body">
                    <a href="{{ route('activity-logs.' . $activityLog->module . '.index') }}"
                       class="btn btn-outline-secondary w-100">
                        <i class="mdi mdi-arrow-left me-1"></i>Back to Activity Logs
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

