@extends('layouts.master')

@section('title', 'Conversations')

@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h4 class="card-title mb-0">
                            <i class="mdi mdi-message-text"></i> Conversations
                        </h4>
                        <div class="card-tools">
                            <button class="btn-outline-primary btn me-2" onclick="refreshInboxes()">
                                <i class="mdi mdi-refresh"></i> Refresh
                            </button>
                            <button type="button" class="btn-gradient-success btn" onclick="syncConversations()">
                                <i class="mdi mdi-sync"></i> Sync Conversations
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    @if(isset($error))
                        <div class="alert alert-warning">
                            <i class="mdi mdi-alert-circle"></i>
                            {{ $error }}
                        </div>
                    @endif

                    @if(empty($inboxes))
                        <div class="alert alert-info text-center">
                            <i class="mdi mdi-sync mdi-48px text-primary"></i>
                            <h5 class="mt-3">No Channels Available</h5>
                            <p class="mb-3">
                                @if(isset($needsSync) && $needsSync)
                                    Click the "Sync Conversations" button above to load channels and conversations from Chatwoot.
                                @else
                                    No conversations have been received yet. Configure webhooks in Chatwoot to start receiving data.
                                @endif
                            </p>
                            @if(isset($needsSync) && $needsSync)
                                <button type="button" class="btn btn-primary btn-lg" onclick="syncConversations()">
                                    <i class="mdi mdi-sync me-2"></i> Sync Channels & Conversations
                                </button>
                            @endif
                        </div>
                    @else
                        <div class="row">
                            @foreach($inboxes as $inbox)
                            <div class="col-lg-4 col-md-6 mb-4">
                                @php
                                    $channelType = $inbox['channel_type'] ?? '';
                                    $channelColor = App\Http\Controllers\ConversationController::getChannelColor($channelType);
                                    $channelIcon = App\Http\Controllers\ConversationController::getChannelIcon($channelType);
                                    $channelName = App\Http\Controllers\ConversationController::getChannelName($channelType);
                                    $cardColor = 'primary';
                                    if (str_contains($channelType, 'Whatsapp')) $cardColor = 'success';
                                    elseif (str_contains($channelType, 'Telegram')) $cardColor = 'info';
                                    elseif (str_contains($channelType, 'Facebook')) $cardColor = 'primary';
                                    elseif (str_contains($channelType, 'Website')) $cardColor = 'secondary';
                                    elseif (str_contains($channelType, 'Email')) $cardColor = 'danger';
                                @endphp
                                <div class="card border-{{ $cardColor }} hover-card">
                                    <div class="card-header bg-{{ $cardColor }} text-white">
                                        <div class="d-flex align-items-center">
                                            <i class="mdi {{ $channelIcon }} me-2"></i>
                                            <div class="flex-grow-1">
                                                <h6 class="card-title mb-0">{{ $inbox['name'] }}</h6>
                                                <small class="opacity-75">{{ $channelName }}</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <!-- Inbox Info -->
                                        <div class="mb-3">
                                            <div class="row text-center">
                                                <div class="col-4">
                                                    <div class="text-center">
                                                        <i class="mdi mdi-account text-muted"></i>
                                                        <p class="mb-0 small text-muted">ID: {{ $inbox['id'] }}</p>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="text-center">
                                                        <i class="mdi mdi-message-text text-muted"></i>
                                                        <p class="mb-0 small text-muted">{{ $inbox['conversations_count'] ?? 0 }}</p>
                                                        <small class="text-muted">Conversations</small>
                                                    </div>
                                                </div>
                                                <div class="col-4">
                                                    <div class="text-center">
                                                        <i class="mdi mdi-clock text-muted"></i>
                                                        <p class="mb-0 small text-muted">{{ $inbox['last_updated'] ? \Carbon\Carbon::parse($inbox['last_updated'])->diffForHumans() : 'Never' }}</p>
                                                        <small class="text-muted">Last Updated</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        @if(!empty($inbox['instance_name']))
                                            <div class="mb-2 text-center">
                                                <span class="badge badge-success">
                                                    Instance: {{ $inbox['instance_name'] }}
                                                </span>
                                            </div>
                                        @endif

                                        <!-- Channel Info -->
                                        <div class="mb-3 d-none">
                                            <div class="d-flex flex-wrap">
                                                <span class="badge badge-primary me-1 mb-1">{{ $inbox['channel_name'] ?? $channelName }}</span>
                                                @if(isset($inbox['events']) && is_array($inbox['events']))
                                                    @foreach($inbox['events'] as $event)
                                                        <span class="badge badge-info me-1 mb-1">{{ $event['type'] ?? $event }}</span>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Description -->
                                        @if(isset($inbox['description']))
                                            <div class="mb-2 d-none">
                                                <small class="text-muted">
                                                    <i class="mdi mdi-information"></i>
                                                    {{ $inbox['description'] }}
                                                </small>
                                            </div>
                                        @endif

                                        <!-- Action Button -->
                                        <div class="text-center mt-3">
                                            <a href="{{ route('conversations.inbox', $inbox['id']) }}" class="btn-{{ $cardColor }} btn">
                                                <i class="mdi mdi-eye"></i> View Conversations
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>

                        <!-- Webhook Info -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="alert alert-light">
                                    <h6><i class="mdi mdi-webhook"></i> Webhook Configuration</h6>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>Conversation Webhook:</strong><br>
                                            <code>{{ url('/api/webhook/conversation') }}</code>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Contact Webhook:</strong><br>
                                            <code>{{ url('/api/webhook/contact') }}</code>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Total Inboxes:</strong><br>
                                            <span class="badge badge-primary">{{ count($inboxes) }}</span>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <i class="mdi mdi-information"></i>
                                            Configure these webhook URLs in your Chatwoot dashboard to start receiving conversation data.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.hover-card {
    transition: transform 0.2s;
}

.hover-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.12);
}

.card-header {
    border-bottom: none;
}
</style>

<script>
function refreshInboxes() {
    // Clear the cache and reload the page
    fetch('{{ route('conversations.index') }}?refresh=true', {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    }).then(response => {
        if (response.ok) {
            location.reload();
        }
    }).catch(error => {
        console.error('Error:', error);
        location.reload();
    });
}

// Add refresh functionality
document.addEventListener('DOMContentLoaded', function() {
    // Auto refresh every 5 minutes if there are no errors
    @if(!isset($error) && !empty($inboxes))
    setInterval(function() {
        // Only refresh if user hasn't interacted recently
        if (document.visibilityState === 'visible') {
            const lastActivity = localStorage.getItem('lastUserActivity') || 0;
            const now = Date.now();
            if (now - lastActivity > 300000) { // 5 minutes of inactivity
                refreshInboxes();
            }
        }
    }, 300000); // 5 minutes
    @endif

    // Track user activity
    ['click', 'scroll', 'keypress'].forEach(event => {
        document.addEventListener(event, () => {
            localStorage.setItem('lastUserActivity', Date.now());
        });
    });
});
</script>

<!-- SYNC CONVERSATIONS -->

<script>
function syncConversations() {
    const btn = event.target;
    const originalText = btn.innerHTML;

    btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Syncing...';
    btn.disabled = true;

    fetch('{{ route("conversations.sync") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Content-Type': 'application/json',
        },
    })
    .then(response => response.json())
    .then(data => {
        if (data.message) {
            alert(`Sync completed!\nImported: ${data.imported}\nUpdated: ${data.updated}\nTotal: ${data.total}`);
            setTimeout(() => window.location.reload(), 2000);
        } else {
            alert('Sync failed: ' + (data.error || 'Unknown error'));
        }
    })
    .catch(error => {
        console.error('Sync error:', error);
        alert('Sync failed. Check console for details.');
    })
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}
</script>
@endsection
