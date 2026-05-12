@extends('layouts.master')

@section('title', 'CRM Tickets')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Tickets</h4>
            <p class="text-muted mb-0">Manage support tickets</p>
        </div>
        @can('create crm tickets')
            <a href="{{ route('crm.hubspot.tickets.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Add Ticket
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.tickets.index') }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control"
                            placeholder="Search by ticket name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Pipeline</label>
                        <select name="pipeline_id" class="form-control">
                            <option value="">All Pipelines</option>
                            @foreach($pipelines as $pipeline)
                                <option value="{{ $pipeline->id }}" {{ ($pipelineId == $pipeline->id) ? 'selected' : '' }}>
                                    {{ $pipeline->label }}
                                </option>
                            @endforeach
                        </select>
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
                    <th>Name</th>
                    <th>Pipeline</th>
                    <th>Status</th>
                    <th>Owner</th>
                    <th>Updated</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $ticket->id }}</span></td>
                        <td>{{ $ticket->name }}</td>
                        <td>{{ $ticket->pipeline?->label ?? '—' }}</td>
                        <td>{{ $ticket->statusOption?->label ?? '—' }}</td>
                        <td>{{ $ticket->owner?->name ?? '—' }}</td>
                        <td>{{ $ticket->updated_at?->format('M d, Y') }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.tickets.show', $ticket) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm tickets')
                                <a href="{{ route('crm.hubspot.tickets.edit', $ticket) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm tickets')
                                <form action="{{ route('crm.hubspot.tickets.destroy', $ticket) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this ticket?');">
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
                        <td colspan="7" class="text-center py-4 text-muted">No tickets found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tickets->hasPages())
        <div class="mt-3">
            {{ $tickets->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

