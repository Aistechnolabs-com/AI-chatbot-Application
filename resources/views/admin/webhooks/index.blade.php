@extends('layouts.master')

@section('title', 'Webhook Endpoints')

@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Chatwoot Webhook Endpoints</h4>
                    <div class="card-tools">
                        <span class="badge badge-info"> Endpoints</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="mdi mdi-information"></i>
                        <strong>Instructions:</strong> Use the webhook URLs below in your Chatwoot configuration.
                        Configure which events to send in Chatwoot's webhook settings.
                    </div>

                    <!-- Webhooks Grid -->
                    <div class="row">
                        @foreach($webhooks as $webhookType => $webhook)
                        <div class="col-md-6">
                            <div class="card border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="card-title mb-0 text-white">
                                        <i class="mdi mdi-webhook "></i> {{ $webhook['name'] }}
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <!-- Webhook URL -->
                                    <div class="mb-3">
                                        <label class="font-weight-bold">Webhook URL:</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" value="{{ $webhook['url'] }}" readonly>
                                            <div class="input-group-append">
                                                <button class="btn btn-outline-secondary" type="button" onclick="copyToClipboard('{{ $webhook['url'] }}')">
                                                    <i class="mdi mdi-content-copy"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Description -->
                                    <div class="mb-3">
                                        <label class="font-weight-bold">Description:</label>
                                        <p class="text-muted mb-0">{{ $webhook['description'] }}</p>
                                    </div>

                                    <!-- Events -->
                                    <div class="mb-3">
                                        <label class="font-weight-bold">Events:</label>
                                        <div>
                                            @foreach($webhook['events'] as $event)
                                                <span class="badge badge-info mr-1">{{ $event }}</span>
                                            @endforeach
                                        </div>
                                    </div>

                                    <!-- Statistics -->
                                    <div class="mb-3">
                                        <div class="row">
                                            <div class="col-6">
                                                <label class="font-weight-bold">Payloads:</label>
                                                <span class="badge badge-success">{{ $webhook['payloads_count'] }}</span>
                                            </div>
                                            <div class="col-6">
                                                <label class="font-weight-bold">Last:</label>
                                                <span class="text-muted">{{ $webhook['last_received'] ?? 'Never' }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Actions -->
                                    <div class="mb-3 mb-0">
                                        <a href="{{ route('admin.webhooks.payloads', $webhookType) }}" class="btn btn-primary btn">
                                            <i class="mdi mdi-eye"></i> View Payloads
                                        </a>
                                    </div>

                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <!-- Quick Setup Instructions -->
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="mdi mdi-book-open"></i> Chatwoot Setup Instructions
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>1. Conversation Webhook Setup:</h6>
                                            <ol>
                                                <li>Go to Chatwoot → Settings → Webhooks</li>
                                                <li>Click "Add Webhook"</li>
                                                <li>URL: <code>{{ url('/api/webhook/conversation') }}</code></li>
                                                <li>Select events: <strong>{{ implode(', ', $webhooks['conversation']['events']) }}</strong></li>
                                                <li>Save</li>
                                            </ol>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>2. Contact Webhook Setup:</h6>
                                            <ol>
                                                <li>Go to Chatwoot → Settings → Webhooks</li>
                                                <li>Click "Add Webhook"</li>
                                                <li>URL: <code>{{ url('/api/webhook/contact') }}</code></li>
                                                <li>Select events: <strong>{{ implode(', ', $webhooks['contact']['events']) }}</strong></li>
                                                <li>Save</li>
                                            </ol>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        // Create a temporary toast notification
        const toast = document.createElement('div');
        toast.className = 'alert alert-success';
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.zIndex = '9999';
        toast.innerHTML = '<i class="mdi mdi-check"></i> Webhook URL copied to clipboard!';
        document.body.appendChild(toast);

        setTimeout(() => {
            document.body.removeChild(toast);
        }, 3000);
    }, function(err) {
        console.error('Could not copy text: ', err);
        alert('Webhook URL copied to clipboard!');
    });
}
</script>
@endsection
