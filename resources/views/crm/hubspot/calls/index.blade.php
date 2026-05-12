@extends('layouts.master')

@section('title', 'CRM Calls')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Calls</h4>
            <p class="text-muted mb-0">Track call activities</p>
        </div>
        @can('create crm calls')
            <a href="{{ route('crm.hubspot.calls.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Log Call
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.calls.index') }}">
                <div class="row g-3">
                    <div class="col-md-10">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control"
                            placeholder="Search by subject or notes">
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
                    <th>Direction</th>
                    <th>Owner</th>
                    <th>Started</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($calls as $call)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $call->id }}</span></td>
                        <td>{{ $call->subject ?? '—' }}</td>
                        <td>{{ $call->direction ?? '—' }}</td>
                        <td>{{ $call->owner?->name ?? '—' }}</td>
                        <td>{{ $call->started_at?->format('M d, Y H:i') ?? '—' }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.calls.show', $call) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm calls')
                                <a href="{{ route('crm.hubspot.calls.edit', $call) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm calls')
                                <form action="{{ route('crm.hubspot.calls.destroy', $call) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this call?');">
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
                        <td colspan="6" class="text-center py-4 text-muted">No calls found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($calls->hasPages())
        <div class="mt-3">
            {{ $calls->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

