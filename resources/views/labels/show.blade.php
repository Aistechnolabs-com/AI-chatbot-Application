@extends('layouts.master')

@section('title', 'Label Details')

@section('content')
<div class="row">
    <div class="col-lg-10 offset-lg-1">
        <div class="card">
            <div class="card-body">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="card-title mb-1">Label Details</h4>
                        <p class="text-muted mb-0">View label information and usage</p>
                    </div>
                    <div class="d-flex gap-2">
                        @can('edit labels')
                            @if($label->created_by == auth()->id() || auth()->user()->isSuperAdmin())
                                <a href="{{ route('crm.labels.edit', $label) }}" class="btn btn-primary">
                                    <i class="mdi mdi-pencil me-2"></i>Edit Label
                                </a>
                            @endif
                        @endcan
                        <a href="{{ route('crm.labels.index') }}" class="btn btn-secondary">
                            <i class="mdi mdi-arrow-left me-2"></i>Back
                        </a>
                    </div>
                </div>

                <!-- Label Preview Card -->
                <div class="card bg-light mb-4">
                    <div class="card-body text-center py-4">
                        <h2 class="mb-3">
                            <span class="badge" style="background-color: {{ $label->color }}; color: white; font-size: 24px; padding: 12px 24px;">
                                <i class="mdi mdi-label"></i> {{ $label->name }}
                            </span>
                        </h2>
                        <div class="d-flex justify-content-center gap-3 flex-wrap">
                            @if($label->is_global)
                                <span class="badge bg-success">
                                    <i class="mdi mdi-earth"></i> Global Label
                                </span>
                            @else
                                <span class="badge bg-info">
                                    <i class="mdi mdi-account"></i> Individual Label
                                </span>
                            @endif
                            <span class="badge {{ $label->is_active ? 'bg-success' : 'bg-danger' }}">
                                {{ $label->is_active ? 'Active' : 'Inactive' }}
                            </span>
                            <span class="badge bg-secondary">
                                {{ $label->usage_count }} uses
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Details Grid -->
                <div class="row mb-4">
                    <!-- Basic Information -->
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title text-primary mb-3">
                                    <i class="mdi mdi-information-outline"></i> Basic Information
                                </h6>

                                <div class="mb-3">
                                    <label class="text-muted small">Label Name</label>
                                    <p class="mb-0 fw-bold">{{ $label->name }}</p>
                                </div>

                                <div class="mb-3">
                                    <label class="text-muted small">Label Color</label>
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width: 30px; height: 30px; background-color: {{ $label->color }}; border-radius: 6px; border: 1px solid #dee2e6;"></div>
                                        <span class="fw-bold">{{ $label->color }}</span>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="text-muted small">Type</label>
                                    <p class="mb-0">
                                        @if($label->is_global)
                                            <span class="badge bg-success">
                                                <i class="mdi mdi-earth"></i> Global
                                            </span>
                                            <small class="text-muted d-block mt-1">Visible to all users</small>
                                        @else
                                            <span class="badge bg-info">
                                                <i class="mdi mdi-account"></i> Individual
                                            </span>
                                            <small class="text-muted d-block mt-1">Only visible to creator</small>
                                        @endif
                                    </p>
                                </div>

                                <div class="mb-0">
                                    <label class="text-muted small">Status</label>
                                    <p class="mb-0">
                                        <span class="badge {{ $label->is_active ? 'bg-success' : 'bg-danger' }}">
                                            <i class="mdi {{ $label->is_active ? 'mdi-check-circle' : 'mdi-close-circle' }}"></i>
                                            {{ $label->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <h6 class="card-title text-primary mb-3">
                                    <i class="mdi mdi-chart-box-outline"></i> Statistics & Metadata
                                </h6>

                                <div class="mb-3">
                                    <label class="text-muted small">Usage Count</label>
                                    <p class="mb-0 fw-bold">{{ $label->usage_count }} times</p>
                                </div>

                                <div class="mb-3">
                                    <label class="text-muted small">Created By</label>
                                    <p class="mb-0">
                                        <i class="mdi mdi-account-circle"></i> {{ $label->creator->name }}
                                        <small class="text-muted d-block">{{ $label->creator->email }}</small>
                                    </p>
                                </div>

                                <div class="mb-3">
                                    <label class="text-muted small">Created At</label>
                                    <p class="mb-0">{{ $label->created_at->format('M d, Y H:i') }}</p>
                                </div>

                                <div class="mb-0">
                                    <label class="text-muted small">Last Updated</label>
                                    <p class="mb-0">
                                        {{ $label->updated_at->format('M d, Y H:i') }}
                                        @if($label->updater)
                                            <small class="text-muted d-block">by {{ $label->updater->name }}</small>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                @if($label->description)
                <div class="card mb-4">
                    <div class="card-body">
                        <h6 class="card-title text-primary mb-3">
                            <i class="mdi mdi-text-box-outline"></i> Description
                        </h6>
                        <p class="mb-0">{{ $label->description }}</p>
                    </div>
                </div>
                @endif

                <!-- Recent Conversations -->
                @if($label->conversations->count() > 0)
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title text-primary mb-3">
                            <i class="mdi mdi-message-text-outline"></i> Recent Conversations Using This Label
                        </h6>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Conversation ID</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Last Updated</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($label->conversations as $conversation)
                                    <tr>
                                        <td>
                                            <span class="badge bg-secondary">#{{ $conversation->id }}</span>
                                        </td>
                                        <td>
                                            <div>
                                                <strong>{{ $conversation?->client?->name ?? 'Unknown' }}</strong>
                                                @if($conversation?->client?->email)
                                                    <small class="text-muted d-block">{{ $conversation?->client?->email }}</small>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $conversation->status === 'open' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($conversation->status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <small>{{ $conversation->updated_at->diffForHumans() }}</small>
                                        </td>
                                        <td>
                                            <a href="{{ route('conversations.chat', ['conversation_id' => $conversation->id]) }}"
                                               class="btn btn-sm btn-primary"
                                               title="View Conversation">
                                                <i class="mdi mdi-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($label->usage_count > 10)
                            <div class="text-center mt-3">
                                <small class="text-muted">Showing latest 10 of {{ $label->usage_count }} conversations</small>
                            </div>
                        @endif
                    </div>
                </div>
                @else
                <div class="card">
                    <div class="card-body text-center py-4">
                        <i class="mdi mdi-label-off-outline mdi-48px text-muted mb-2"></i>
                        <h5>No Conversations Yet</h5>
                        <p class="text-muted mb-0">This label hasn't been used on any conversations yet.</p>
                    </div>
                </div>
                @endif

            </div>
        </div>
    </div>
</div>
@endsection

