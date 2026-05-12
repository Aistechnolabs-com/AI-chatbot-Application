@extends('layouts.master')

@section('title', $webhookName . ' - Payloads')

@section('content')
<div class="content-wrapper">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">{{ $webhookName }} - Payload History</h4>
                    <div class="card-tools">
                        <a href="{{ route('admin.webhooks.index') }}" class="btn-secondary btn">
                            <i class="mdi mdi-arrow-left"></i> Back to Webhooks
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    @if(count($webhookPayloads) > 0)
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Event</th>
                                        <th>Received At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($webhookPayloads as $payload)
                                    <tr>
                                        <td>{{ $payload['id'] }}</td>
                                        <td>
                                            <span class="badge badge-info">{{ $payload['event'] }}</span>
                                        </td>
                                        <td>{{ $payload['received_at']->format('M d, Y H:i:s') }}</td>
                                        <td>
                                            <button class="btn btn-primary" onclick="viewPayload({{ $payload['id'] }})">
                                                <i class="mdi mdi-eye"></i> View
                                            </button>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Payload Modal -->
                        @foreach($webhookPayloads as $payload)
                        <div class="modal fade" id="payloadModal{{ $payload['id'] }}" tabindex="-1" role="dialog">
                            <div class="modal-dialog modal-lg" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Payload #{{ $payload['id'] }} - {{ $payload['event'] }}</h5>
                                        <button type="button" class="close" data-dismiss="modal">
                                            <span>&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="font-weight-bold">Received At:</label>
                                            <p>{{ $payload['received_at']->format('M d, Y H:i:s') }}</p>
                                        </div>
                                        <div class="mb-3">
                                            <label class="font-weight-bold">Payload:</label>
                                            <pre class="bg-light p-3 rounded" style="max-height: 400px; overflow-y: auto;"><code>{{ $payload['payload'] }}</code></pre>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                        <button type="button" class="btn btn-primary" onclick="copyPayload({{ $payload['id'] }})">
                                            <i class="mdi mdi-content-copy"></i> Copy JSON
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    @else
                        <div class="text-center py-5">
                            <i class="mdi mdi-database-off" style="font-size: 4rem; color: #ccc;"></i>
                            <h4 class="mt-3 text-muted">No Payloads Found</h4>
                            <p class="text-muted">No webhook payloads have been received yet.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function viewPayload(id) {
    $('#payloadModal' + id).modal('show');
}

function copyPayload(id) {
    const payloadText = document.querySelector('#payloadModal' + id + ' pre code').textContent;
    navigator.clipboard.writeText(payloadText).then(function() {
        // Create a temporary toast notification
        const toast = document.createElement('div');
        toast.className = 'alert alert-success';
        toast.style.position = 'fixed';
        toast.style.top = '20px';
        toast.style.right = '20px';
        toast.style.zIndex = '9999';
        toast.innerHTML = '<i class="mdi mdi-check"></i> Payload copied to clipboard!';
        document.body.appendChild(toast);

        setTimeout(() => {
            document.body.removeChild(toast);
        }, 3000);
    }, function(err) {
        console.error('Could not copy text: ', err);
        alert('Payload copied to clipboard!');
    });
}
</script>
@endsection
