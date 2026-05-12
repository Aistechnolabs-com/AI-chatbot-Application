@extends('layouts.master')

@section('title', 'Inbox: ' . $inbox['name'])

@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex align-items-center">
                        <a href="{{ route('conversations.index') }}" class="btn-outline-secondary btn me-3">
                            <i class="mdi mdi-arrow-left"></i> Back
                        </a>
                        <div class="flex-grow-1">
                            @php
                                $channelType = $inbox['channel_type'] ?? '';
                                $channelIcon = App\Http\Controllers\ConversationController::getChannelIcon($channelType);
                                $channelName = App\Http\Controllers\ConversationController::getChannelName($channelType);
                            @endphp
                            <h4 class="card-title mb-0">
                                <i class="mdi {{ $channelIcon }}"></i>
                                {{ $inbox['name'] }}
                            </h4>
                            <small class="text-muted">{{ $channelName }}</small>
                        </div>
                        <div class="card-tools">
                            @php
                                $channelColor = App\Http\Controllers\ConversationController::getChannelColor($channelType);
                                $cardColor = 'primary';
                                if (str_contains($channelType, 'Whatsapp')) $cardColor = 'success';
                                elseif (str_contains($channelType, 'Telegram')) $cardColor = 'info';
                                elseif (str_contains($channelType, 'Facebook')) $cardColor = 'primary';
                                elseif (str_contains($channelType, 'Website')) $cardColor = 'secondary';
                                elseif (str_contains($channelType, 'Email')) $cardColor = 'danger';
                            @endphp
                            <span class="badge badge-{{ $cardColor }}">
                                {{ count($conversations) }} Conversations
                            </span>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Inbox Info -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="alert alert-{{ $cardColor }}">
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Channel ID:</strong> {{ $inbox['id'] }}<br>
                                        <strong>Channel:</strong> {{ $channelName }}<br>
                                        <strong>Type:</strong> {{ $channelType }}<br>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Conversations:</strong> {{ $inboxStats['count'] ?? 0 }}<br>
                                        <strong>Last Updated:</strong> {{ $inboxStats['last_updated'] ? \Carbon\Carbon::parse($inboxStats['last_updated'])->diffForHumans() : 'Never' }}<br>
                                        @if(isset($inbox['description']))
                                            <strong>Description:</strong> {{ $inbox['description'] }}<br>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <!-- Status filters -->
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">Filter by Status</h6>
                                </div>
                                <div class="card-body">
                                    <div class="btn-group-vertical w-100" role="group">
                                        <a href="{{ route('conversations.inbox', $inbox['id']) }}" class="btn btn-outline-success">
                                            <i class="mdi mdi-message-text"></i> Open
                                        </a>
                                        <a href="{{ route('conversations.inbox', $inbox['id']) }}?status=resolved" class="btn btn-outline-secondary">
                                            <i class="mdi mdi-check-circle"></i> Resolved
                                        </a>
                                        <a href="{{ route('conversations.inbox', $inbox['id']) }}?status=pending" class="btn btn-outline-warning">
                                            <i class="mdi mdi-clock"></i> Pending
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Conversations List -->
                    @if(empty($conversations))
                        <div class="alert alert-info text-center">
                            <i class="mdi mdi-message-outline"></i>
                            <h5>No conversations found</h5>
                            <p class="mb-0">There are no conversations in this inbox at the moment.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Assignee</th>
                                        <th>Last Activity</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($conversations as $conversation)
                                    <tr>
                                        <td>
                                            <strong>#{{ $conversation['display_id'] ?? $conversation['id'] }}</strong>
                                        </td>
                                        <td>
                                            @if(isset($conversation['meta']['sender']))
                                                <div>
                                                    <div class="font-weight-bold">
                                                        {{ $conversation['meta']['sender']['name'] ?? 'Unknown' }}
                                                    </div>
                                                    @if(isset($conversation['meta']['sender']['email']))
                                                        <small class="text-muted">{{ $conversation['meta']['sender']['email'] }}</small>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="text-muted">Unknown Contact</span>
                                            @endif
                                        </td>
                                        <td>
                                            @php
                                                $statusColors = [
                                                    'open' => 'success',
                                                    'resolved' => 'secondary', 
                                                    'pending' => 'warning',
                                                    'snoozed' => 'info'
                                                ];
                                                $status = $conversation['status'] ?? 'unknown';
                                                $color = $statusColors[$status] ?? 'dark';
                                            @endphp
                                            <span class="badge badge-{{ $color }}">
                                                {{ ucfirst($status) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if(isset($conversation['priority']) && $conversation['priority'])
                                                @php
                                                    $priorityColors = [
                                                        'urgent' => 'danger',
                                                        'high' => 'warning',
                                                        'medium' => 'info',
                                                        'low' => 'secondary'
                                                    ];
                                                    $priority = $conversation['priority'];
                                                    $priorityColor = $priorityColors[$priority] ?? 'secondary';
                                                @endphp
                                                <span class="badge badge-{{ $priorityColor }}">
                                                    {{ ucfirst($priority) }}
                                                </span>
                                            @else
                                                <span class="text-muted">None</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(isset($conversation['meta']['assignee']))
                                                <small>{{ $conversation['meta']['assignee']['name'] }}</small>
                                            @else
                                                <span class="text-muted">Unassigned</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if(isset($conversation['last_activity_at']))
                                                <div>
                                                    {{ \Carbon\Carbon::parse($conversation['last_activity_at'])->diffForHumans() }}
                                                </div>
                                                <small class="text-muted">
                                                    {{ \Carbon\Carbon::parse($conversation['last_activity_at'])->format('M d, Y H:i') }}
                                                </small>
                                            @else
                                                <span class="text-muted">Unknown</span>
                                            @endif
                                        </td>
                                       
                                        <td>
                                            <a href="{{ route('conversations.show', $conversation['id']) }}" 
                                               class="btn btn-outline-primary">
                                                <i class="mdi mdi-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@endsection 