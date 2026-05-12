@extends('layouts.master')

@section('title', 'Channel Management')

@push('styles')
    <style>
        table.table td {
            vertical-align: top;
        }
    </style>
@endpush
@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box">
                    <h4 class="page-title">Channel Management</h4>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5 class="card-title mb-0">Total Channels ({{ count($chatwootInboxes) }})</h5>
                            </div>
                            <div class="col-md-6 text-md-end">
                                @can('create channels')
                                    <div class="btn-group me-2 mt-2 mt-md-0">
                                        <button type="button" class="btn btn-primary dropdown-toggle" data-bs-toggle="dropdown"
                                            aria-expanded="false">
                                            <i class="mdi mdi-plus me-1"></i> Create Channel
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('super-admin.channels.create-telegram') }}">
                                                    <i class="mdi mdi-send-circle me-2 text-info"></i> Telegram Bot
                                                </a>
                                            </li>
                                            <li>
                                                <hr class="dropdown-divider">
                                            </li>
                                            <li>
                                                <a class="dropdown-item text-muted" href="#" onclick="return false;"
                                                    style="cursor: default;">
                                                    <i class="mdi mdi-whatsapp me-2"></i> WhatsApp <small
                                                        class="text-muted">(via Sync)</small>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                    <form action="{{ route('super-admin.channels.sync') }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-success mt-2 mt-md-0">
                                            <i class="mdi mdi-sync me-1"></i> Sync Channels
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Channels List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        @if(count($chatwootInboxes) > 0)
                            <div class="table-responsive">
                                <table class="table table-striped table-centered mb-0">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Type</th>
                                            <th>Department</th>
                                            <th>Description</th>
                                            {{-- <th>Admins</th> --}}
                                            <th>Conversations</th>
                                            <th>Greeting</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($chatwootInboxes as $key => $inbox)
                                            <tr>
                                                <td>
                                                    <strong>{{ $key + 1 }}</strong>
                                                </td>
                                                <td>
                                                    <strong>{{ $inbox['name'] }}</strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">{{ $inbox['channel_type'] ?? 'Unknown' }}</span>
                                                </td>
                                                <td>
                                                    @php
                                                        $channel = $channels->firstWhere('id', $inbox['id']);
                                                    @endphp
                                                    @if($channel && $channel->department)
                                                        <span class="badge bg-light text-dark">
                                                            {{ $channel->department->department_name }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span
                                                        class="text-muted">{{ \Illuminate\Support\Str::limit($inbox['description'] ?? 'Main customer support channel for ' . ($inbox['channel_type'] ?? 'Unknown') . ' communications', 50) }}</span>
                                                </td>
                                                {{-- <td>
                                                    @php
                                                    // Since we're now using database channels directly, find by ID
                                                    $channel = $channels->firstWhere('id', $inbox['id']);
                                                    $adminCount = $channel ? $channel->admins->count() : 0;
                                                    @endphp
                                                    <span class="badge bg-secondary">{{ $adminCount }}</span>
                                                    <small class="text-muted d-block mt-1">
                                                        @if($adminCount > 0)
                                                        {{ $adminCount }} admin(s)
                                                        @else
                                                        No admins assigned
                                                        @endif
                                                    </small>
                                                </td> --}}
                                                <td>
                                                    <span class="badge bg-primary">{{ $inbox['conversation_count'] ?? 0 }}</span>
                                                </td>
                                                <td>
                                                    @php
                                                        $channel = $channels->firstWhere('id', $inbox['id']);
                                                        $greetingEnabled = $channel && isset($channel->configuration['greeting_enabled']) && $channel->configuration['greeting_enabled'];
                                                        $hasGreetingMessage = $channel && !empty($channel->configuration['greeting_message']);
                                                    @endphp
                                                    @if($greetingEnabled && $hasGreetingMessage)
                                                        <span class="badge bg-success"
                                                            title="Greeting message is enabled and configured">
                                                            <i class="mdi mdi-check-circle"></i> Enabled
                                                        </span>
                                                    @elseif($greetingEnabled && !$hasGreetingMessage)
                                                        <span class="badge bg-warning" title="Greeting is enabled but no message set">
                                                            <i class="mdi mdi-alert"></i> No Message
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary" title="Greeting message is disabled">
                                                            <i class="mdi mdi-close-circle"></i> Disabled
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge bg-success">Active</span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        @can('view channels')
                                                            <a href="{{ route('super-admin.channels.show', $inbox['id']) }}"
                                                                class="btn btn-sm btn-outline-primary" title="View Details">
                                                                <i class="mdi mdi-eye"></i>
                                                            </a>
                                                        @endcan
                                                        @can('edit channels')
                                                            <a href="{{ route('super-admin.channels.edit', $inbox['id']) }}"
                                                                class="btn btn-sm btn-outline-success" title="Edit Channel & Greeting">
                                                                <i class="mdi mdi-pencil"></i>
                                                            </a>
                                                        @endcan
                                                        @can('assign channels')
                                                            <a href="{{ route('super-admin.channels.manage-access', $inbox['id']) }}"
                                                                class="btn btn-sm btn-outline-warning" title="Manage Access">
                                                                <i class="mdi mdi-account-key"></i>
                                                            </a>
                                                        @endcan
                                                        <a href="{{ route('conversations.chat') }}"
                                                            class="btn btn-sm btn-outline-info" title="View Conversations">
                                                            <i class="mdi mdi-message-text"></i>
                                                        </a>
                                                        @can('delete channels')
                                                            <form action="{{ route('super-admin.channels.destroy', $inbox['id']) }}"
                                                                method="POST" class="d-inline"
                                                                onsubmit="return confirm('Are you sure you want to delete this channel? This action cannot be undone.')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger"
                                                                    title="Delete Channel">
                                                                    <i class="mdi mdi-delete"></i>
                                                                </button>
                                                            </form>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                        @else
                            <div class="text-center py-5">
                                <i class="mdi mdi-sync mdi-72px text-muted"></i>
                                <h4 class="mt-3">No Channels Found</h4>
                                <p class="text-muted">Sync with to import your channels and conversations.</p>

                                <div class="alert alert-info text-start mt-4">
                                    <h6><i class="mdi mdi-lightbulb me-2"></i>What happens when you sync:</h6>
                                    <ul class="mb-0">
                                        <li>Import all your inboxes as channels</li>
                                        <li>Sync conversations and messages</li>
                                        <li>Create client records from contacts</li>
                                        <li>Keep everything up to date</li>
                                    </ul>
                                </div>

                                <form action="{{ route('super-admin.channels.sync') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="mdi mdi-sync me-1"></i> Sync Channels
                                    </button>
                                </form>
                                <p class="text-muted mt-3">
                                    <small><i class="mdi mdi-information me-1"></i>Channels can only be created through
                                        and synced here.</small>
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if(count($chatwootInboxes) > 0)
            <!-- Channel Statistics -->
            <!-- <div class="row mt-3">
                                    <div class="col-md-3">
                                        <div class="card text-center">
                                            <div class="card-body">
                                                <h3 class="text-primary">{{ count($chatwootInboxes) }}</h3>
                                                <p class="text-muted mb-0">Total Channels</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card text-center">
                                            <div class="card-body">
                                                <h3 class="text-success">{{ count($chatwootInboxes) }}</h3>
                                                <p class="text-muted mb-0">Active Channels</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card text-center">
                                            <div class="card-body">
                                                <h3 class="text-info">1</h3>
                                                <p class="text-muted mb-0">Total Access Grants</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card text-center">
                                            <div class="card-body">
                                                <h3 class="text-warning">{{ collect($chatwootInboxes)->sum('conversation_count') }}</h3>
                                                <p class="text-muted mb-0">Total Conversations</p>
                                            </div>
                                        </div>
                                    </div>
                                </div> -->
        @endif
    </div>
@endsection