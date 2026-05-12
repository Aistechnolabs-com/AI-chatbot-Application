@extends('layouts.master')

@section('title', 'CRM Mail Inbox')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Mail Inbox</h4>
            <p class="text-muted mb-0">Manage email threads</p>
        </div>
        @can('create crm mail')
            <a href="{{ route('crm.hubspot.mail.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Add Thread
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.mail.index') }}">
                <div class="row g-3">
                    <div class="col-md-10">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control"
                            placeholder="Search by subject">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="mdi mdi-magnify me-1"></i> Filter
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Subject</th>
                    <th>Contact</th>
                    <th>Company</th>
                    <th>Last Message</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($threads as $thread)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $thread->id }}</span></td>
                        <td>{{ $thread->subject ?? '—' }}</td>
                        <td>{{ $thread->contact ? trim(($thread->contact->first_name ?? '') . ' ' . ($thread->contact->last_name ?? '')) : '—' }}</td>
                        <td>{{ $thread->crmCompany?->name ?? '—' }}</td>
                        <td>{{ $thread->last_message_at?->format('M d, Y H:i') ?? '—' }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.mail.show', $thread) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm mail')
                                <a href="{{ route('crm.hubspot.mail.edit', $thread) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm mail')
                                <form action="{{ route('crm.hubspot.mail.destroy', $thread) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this thread?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">
                                        <i class="mdi mdi-delete"></i>
                                    </button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No threads found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($threads->hasPages())
        <div class="mt-3">
            {{ $threads->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

