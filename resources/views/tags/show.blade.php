@extends('layouts.master')

@section('title', 'Tag Details')

@section('content')

<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <span class="badge px-3 py-2" style="background-color: {{ $tag->color }}; color: white; font-size: 16px;">
            <i class="mdi mdi-tag me-2"></i>{{ $tag->name }}
        </span>
        @if ($tag->is_active)
        <span class="badge bg-success">
            <i class="mdi mdi-check-circle me-1"></i>Active
        </span>
        @else
        <span class="badge bg-secondary">
            <i class="mdi mdi-cancel me-1"></i>Inactive
        </span>
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <div class="d-flex gap-3 justify-content-md-end flex-wrap">
            @can('edit tags')
            <a href="{{ route('crm.tags.edit', $tag) }}" class="btn btn-primary">
                <i class="mdi mdi-pencil me-1"></i>Edit Tag
            </a>
            @endcan
            <a href="{{ route('crm.tags.index') }}" class="btn btn-outline-secondary">
                <i class="mdi mdi-arrow-left me-1"></i>Back to Tags
            </a>
        </div>
    </div>
</div>


<div class="row">
    <!-- Tag Information -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
            <h5 class="mb-3">Tag Description</h5>
            <div class="card bg-light border-0 mb-4">
                <div class="card-body">
                    <p class="mb-0">{{ $tag->description }}</p>
                </div>
            </div>

            <!-- Statistics -->
            <h5 class="mb-3">Statistics</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="mdi mdi-message-text text-primary" style="font-size: 32px;"></i>
                            <h3 class="mt-2 mb-0">{{ $statistics['total_conversations'] }}</h3>
                            <p class="text-muted small mb-0">Total Conversations</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="mdi mdi-checkbox-marked-circle text-success" style="font-size: 32px;"></i>
                            <h3 class="mt-2 mb-0">{{ $statistics['active_conversations'] }}</h3>
                            <p class="text-muted small mb-0">Active Conversations</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <i class="mdi mdi-check-all text-info" style="font-size: 32px;"></i>
                            <h3 class="mt-2 mb-0">{{ $statistics['resolved_conversations'] }}</h3>
                            <p class="text-muted small mb-0">Resolved Conversations</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Conversations -->
            @if ($tag->conversations->count() > 0)
            <h5 class="mb-3">Recent Conversations with This Tag</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>Conversation ID</th>
                            <th>Contact</th>
                            <th>Status</th>
                            <th>Last Activity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tag->conversations as $conversation)
                        <tr>
                            <td>
                                <a href="{{ route('conversations.show', $conversation) }}">
                                    #{{ $conversation->display_id ?? $conversation->id }}
                                </a>
                            </td>
                            <td>
                                @if ($conversation->client)
                                {{ $conversation->client->full_name }}
                                @else
                                <span class="text-muted">Unknown</span>
                                @endif
                            </td>
                            <td>
                                @php
                                $statusColors = [
                                'open' => 'success',
                                'resolved' => 'secondary',
                                'pending' => 'warning',
                                'snoozed' => 'info',
                                ];
                                $statusColor = $statusColors[$conversation->status] ?? 'dark';
                                @endphp
                                <span class="badge bg-{{ $statusColor }}">
                                    {{ ucfirst($conversation->status) }}
                                </span>
                            </td>
                            <td>
                                {{ $conversation->last_activity_at ? $conversation->last_activity_at->diffForHumans() : 'N/A' }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="alert alert-info">
                <i class="mdi mdi-information me-2"></i>
                This tag hasn't been assigned to any conversations yet.
            </div>
            @endif
        </div>
        </div>
    </div>

    <!-- Sidebar Info -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
            <!-- Tag Details -->
            <div class="card bg-light border-0 mb-3">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="mdi mdi-information text-info me-2"></i>Tag Details
                    </h6>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-3">
                            <strong class="d-block text-muted mb-1">Color</strong>
                            <div class="d-flex align-items-center gap-2">
                                <div
                                    style="width: 30px; height: 30px; background-color: {{ $tag->color }}; border-radius: 4px; border: 1px solid #dee2e6;">
                                </div>
                                <span>{{ $tag->color }}</span>
                            </div>
                        </li>
                        <li class="mb-3">
                            <strong class="d-block text-muted mb-1">Created</strong>
                            {{ $tag->created_at->format('M d, Y \a\t h:i A') }}
                        </li>
                        <li class="mb-3">
                            <strong class="d-block text-muted mb-1">Created By</strong>
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-account-circle text-muted me-2" style="font-size: 20px;"></i>
                                {{ $tag->creator->name ?? 'N/A' }}
                            </div>
                        </li>
                        <li class="mb-3">
                            <strong class="d-block text-muted mb-1">Last Updated</strong>
                            {{ $tag->updated_at->format('M d, Y \a\t h:i A') }}
                        </li>
                        @if ($tag->updater)
                        <li>
                            <strong class="d-block text-muted mb-1">Updated By</strong>
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-account-circle text-muted me-2" style="font-size: 20px;"></i>
                                {{ $tag->updater->name }}
                            </div>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>

            <!-- AI Integration Info -->
            <div class="card bg-primary bg-opacity-10 border-primary">
                <div class="card-body">
                    <h6 class="card-title text-primary">
                        <i class="mdi mdi-robot me-2"></i>AI Integration
                    </h6>
                    <p class="small mb-3">
                        This tag is {{ $tag->is_active ? 'currently' : 'not' }} available to the AI assistant for automatic
                        conversation classification.
                    </p>
                    @if ($tag->is_active)
                    <p class="small mb-0">
                        <i class="mdi mdi-check-circle text-success me-1"></i>
                        AI can assign this tag based on the description provided.
                    </p>
                    @else
                    <p class="small mb-0">
                        <i class="mdi mdi-alert text-warning me-1"></i>
                        Activate this tag to enable AI assignment.
                    </p>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title mb-3">Actions</h6>
                    <div class="d-grid gap-2">
                        @can('edit tags')
                        <a href="{{ route('crm.tags.edit', $tag) }}" class="btn btn-primary">
                            <i class="mdi mdi-pencil me-2"></i>Edit Tag
                        </a>
                        <form action="{{ route('crm.tags.toggle-status', $tag) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-{{ $tag->is_active ? 'warning' : 'success' }} w-100">
                                <i class="mdi mdi-{{ $tag->is_active ? 'pause-circle' : 'play-circle' }} me-2"></i>
                                {{ $tag->is_active ? 'Deactivate' : 'Activate' }} Tag
                            </button>
                        </form>
                        @endcan
                        @can('delete tags')
                        <form action="{{ route('crm.tags.destroy', $tag) }}" method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this tag? This action cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger w-100" {{ $tag->isUsed() ? 'disabled' : '' }}>
                                <i class="mdi mdi-delete me-2"></i>Delete Tag
                            </button>
                        </form>
                        @if ($tag->isUsed())
                        <small class="text-muted text-center">
                            <i class="mdi mdi-information me-1"></i>
                            Cannot delete tag assigned to conversations
                        </small>
                        @endif
                        @endcan
                    </div>
                </div>
            </div>
            </div>
        </div>
    </div>

</div>

@endsection