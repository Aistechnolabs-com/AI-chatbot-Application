@extends('layouts.master')

@section('title', 'Channel Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">{{ $channel->name }}</h4>
            </div>
        </div>
    </div>

    <!-- Channel Info -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col">
                            <h4 class="header-title">Channel Information</h4>
                        </div>
                        <div class="col-auto">
                            <div class="btn-group">
                                @can('edit channels')
                                <a href="{{ route('super-admin.channels.edit', $channel) }}" class="btn btn-primary">
                                    <i class="mdi mdi-pencil me-1"></i> Edit Channel
                                </a>
                                @endcan
                                @can('assign channels')
                                <a href="{{ route('super-admin.channels.manage-access', $channel) }}" class="btn btn-success">
                                    <i class="mdi mdi-account-key me-1"></i> Manage Access
                                </a>
                                @endcan
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Name:</strong></td>
                                    <td>{{ $channel->name }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td>
                                        <span class="badge bg-info">{{ ucfirst($channel->type) }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Company:</strong></td>
                                    <td>
                                        @if($channel->company)
                                            <span class="fw-bold text-black">{{ $channel->company->company_name }}</span>
                                        @else
                                            <span class="text-muted fst-italic">No Company</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <span class="badge {{ $channel->is_active ? 'bg-success' : 'bg-danger' }}">
                                            {{ $channel->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Created By:</strong></td>
                                    <td>{{ $channel->creator->name }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td><strong>Admins with Access:</strong></td>
                                    <td><span class="badge bg-secondary">{{ $channel->admins->count() }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Total Conversations:</strong></td>
                                    <td><span class="badge bg-primary">{{ $channel->conversations->count() }}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td>{{ $channel->created_at->setTimezone('Asia/Kolkata')->format('M d, Y h:i:s A') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Updated:</strong></td>
                                    <td>{{ $channel->updated_at->setTimezone('Asia/Kolkata')->format('M d, Y h:i:s A') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if($channel->description)
                        <div class="mt-3">
                            <h6>Description:</h6>
                            <p class="text-muted">{{ $channel->description }}</p>
                        </div>
                    @endif

                    <!-- Greeting Message Section -->
                    @php
                        $greetingEnabled = $channel->configuration['greeting_enabled'] ?? false;
                        $greetingMessage = $channel->configuration['greeting_message'] ?? null;
                    @endphp
                    <div class="mt-3">
                        <h6>Greeting Message:</h6>
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <strong class="me-2">Status:</strong>
                                    <span class="badge {{ $greetingEnabled ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $greetingEnabled ? 'Enabled' : 'Disabled' }}
                                    </span>
                                </div>
                                @if($greetingEnabled && $greetingMessage)
                                    <div class="mt-2">
                                        <strong>Message:</strong>
                                        <div class="p-2 bg-white rounded mt-1">
                                            {{ $greetingMessage }}
                                        </div>
                                    </div>
                                @elseif($greetingEnabled && !$greetingMessage)
                                    <div class="alert alert-warning mb-0 mt-2">
                                        <i class="mdi mdi-alert me-1"></i> Greeting is enabled but no message is set.
                                    </div>
                                @else
                                    <p class="text-muted mb-0 mt-2">No greeting message configured for this channel.</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($channel->configuration && count($channel->configuration) > 0)
                        <div class="mt-3">
                            <h6>Configuration:</h6>
                            <pre class="bg-light p-3 rounded"><code>{{ json_encode($channel->configuration, JSON_PRETTY_PRINT) }}</code></pre>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Quick Stats -->
            <div class="card">
                <div class="card-header">
                    <h5 class="header-title">Quick Stats</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <h3 class="text-primary">{{ $channel->admins->count() }}</h3>
                        <p class="text-muted mb-0">Admins with Access</p>
                    </div>
                    <div class="text-center mb-3">
                        <h3 class="text-success">{{ $channel->getAccessibleAgents()->count() }}</h3>
                        <p class="text-muted mb-0">Total Agents</p>
                    </div>
                    <div class="text-center">
                        <h3 class="text-info">{{ $channel->conversations->count() }}</h3>
                        <p class="text-muted mb-0">Conversations</p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <div class="card-header">
                    <h5 class="header-title">Quick Actions</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        @can('edit channels')
                        <a href="{{ route('super-admin.channels.edit', $channel) }}" class="btn btn-outline-primary">
                            <i class="mdi mdi-pencil me-1"></i> Edit Channel
                        </a>
                        @endcan
                        @can('assign channels')
                        <a href="{{ route('super-admin.channels.manage-access', $channel) }}" class="btn btn-outline-success">
                            <i class="mdi mdi-account-key me-1"></i> Manage Access
                        </a>
                        @endcan
                        @can('edit channels')
                        @if($channel->is_active)
                            <button class="btn btn-outline-warning" onclick="toggleChannelStatus(false)">
                                <i class="mdi mdi-pause me-1"></i> Deactivate
                            </button>
                        @else
                            <button class="btn btn-outline-success" onclick="toggleChannelStatus(true)">
                                <i class="mdi mdi-play me-1"></i> Activate
                            </button>
                        @endif
                        @endcan
                        @can('delete channels')
                        <form action="{{ route('super-admin.channels.destroy', $channel) }}" method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this channel? This action cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger w-100">
                                <i class="mdi mdi-delete me-1"></i> Delete Channel
                            </button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Admins with Access -->
    @if($channel->admins->count() > 0)
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="header-title">Admins with Access ({{ $channel->admins->count() }})</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-centered mb-0">
                                <thead>
                                    <tr>
                                        <th>Admin</th>
                                        <th>Email</th>
                                        <th>Agents</th>
                                        <th>Access Granted</th>
                                        <th>Granted By</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($channel->admins as $admin)
                                    <tr>
                                        <td>
                                            <strong>{{ $admin->name }}</strong>
                                            <br><small class="text-muted">{{ $admin->username }}</small>
                                        </td>
                                        <td>{{ $admin->email }}</td>
                                        <td>
                                            <span class="badge bg-info">{{ $admin->agents->count() }}</span>
                                        </td>
                                        <td>{{ $admin->pivot->granted_at ? \Carbon\Carbon::parse($admin->pivot->granted_at)->format('M d, Y') : 'N/A' }}</td>
                                        <td>{{ App\Models\User::find($admin->pivot->granted_by)->name ?? 'N/A' }}</td>
                                        <td>
                                            @can('assign channels')
                                            <form action="{{ route('super-admin.channels.revoke-access', $channel) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Are you sure you want to revoke access for {{ $admin->name }}?')">
                                                @csrf
                                                <input type="hidden" name="admin_id" value="{{ $admin->id }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                    <i class="mdi mdi-account-remove"></i> Revoke
                                                </button>
                                            </form>
                                            @endcan
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Recent Conversations -->
    @if($channel->conversations->count() > 0)
        <div class="row mt-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="header-title">Recent Conversations ({{ $channel->conversations->count() }})</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-centered mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Contact</th>
                                        <th>Status</th>
                                        <th>Assigned To</th>
                                        <th>Messages</th>
                                        <th>Last Activity</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($channel->conversations->take(10) as $conversation)
                                    <tr>
                                        <td>#{{ $conversation->id }}</td>
                                        <td>
                                            @if($conversation->client)
                                                <strong>{{ $conversation->client->display_name }}</strong>
                                                @if($conversation->client->phone)
                                                    <br><small class="text-muted">{{ $conversation->client->phone }}</small>
                                                @elseif($conversation->client->email)
                                                    <br><small class="text-muted">{{ $conversation->client->email }}</small>
                                                @endif
                                            @elseif($conversation->is_group_chat)
                                                <strong>{{ $conversation->group_name ?: ($conversation->contact_display_name ?: 'Telegram Group') }}</strong>
                                                <br><span class="badge bg-primary-subtle text-primary">Group</span>
                                            @else
                                                <span class="text-muted">Unknown Contact</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $conversation->status === 'open' ? 'success' : ($conversation->status === 'pending' ? 'warning' : 'secondary') }}">
                                                {{ ucfirst($conversation->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $conversation->user->name ?? 'Unassigned' }}</td>
                                        <td>
                                            <span class="badge bg-info">{{ $conversation->messages->count() }}</span>
                                        </td>
                                        <td>{{ $conversation->updated_at->diffForHumans() }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($channel->conversations->count() > 10)
                            <div class="text-center mt-3">
                                <small class="text-muted">Showing 10 of {{ $channel->conversations->count() }} conversations</small>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
function toggleChannelStatus(activate) {
    // This would typically make an AJAX call to update the channel status
    // For now, we'll redirect to the edit page
    window.location.href = '{{ route("super-admin.channels.edit", $channel) }}';
}
</script>
@endsection
