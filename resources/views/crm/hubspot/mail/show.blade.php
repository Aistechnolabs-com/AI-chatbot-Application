@extends('layouts.master')

@section('title', 'Thread Details')

@section('content')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Thread Details</h4>
                <a href="{{ route('crm.hubspot.mail.index') }}" class="btn btn-light">Back</a>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Subject:</strong>
                    <div>{{ $thread->subject ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Thread Key:</strong>
                    <div>{{ $thread->thread_key ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Last Message:</strong>
                    <div>{{ $thread->last_message_at?->format('M d, Y H:i') ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title mb-3">Messages</h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Direction</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Sent At</th>
                            <th>Body</th>
                            <th style="width: 80px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($thread->messages as $message)
                            <tr>
                                <td>{{ $message->direction ?? '—' }}</td>
                                <td>{{ $message->from_email ?? '—' }}</td>
                                <td>{{ $message->to_emails ?? '—' }}</td>
                                <td>{{ $message->sent_at?->format('M d, Y H:i') ?? '—' }}</td>
                                <td>{{ $message->body_text ?? '-' }}</td>
                                <td class="text-center">
                                    @can('delete crm mail')
                                        <form action="{{ route('crm.hubspot.mail.messages.destroy', [$thread, $message]) }}" method="POST"
                                            onsubmit="return confirm('Delete this message?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm">
                                                <i class="mdi mdi-delete"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">No messages found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('create crm mail')
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-3">Add Message</h5>
                <form method="POST" action="{{ route('crm.hubspot.mail.messages.store', $thread) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="direction">Direction</label>
                                <input type="text" class="form-control" name="direction" id="direction">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="from_email">From</label>
                                <input type="text" class="form-control" name="from_email" id="from_email">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="to_emails">To</label>
                                <input type="text" class="form-control" name="to_emails" id="to_emails">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="body_text">Body</label>
                        <textarea class="form-control" name="body_text" id="body_text" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="sent_at">Sent At</label>
                        <input type="datetime-local" class="form-control" name="sent_at" id="sent_at">
                    </div>
                    <button type="submit" class="btn btn-primary">Add Message</button>
                </form>
            </div>
        </div>
    @endcan
@endsection

