@extends('layouts.master')

@section('title', 'CRM Deals')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Deals</h4>
            <p class="text-muted mb-0">Manage sales pipeline deals</p>
        </div>
        @can('create crm deals')
            <a href="{{ route('crm.hubspot.deals.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Add Deal
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.deals.index') }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control"
                            placeholder="Search by deal name">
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
                    <th>Stage</th>
                    <th>Amount</th>
                    <th>Owner</th>
                    <th>Updated</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deals as $deal)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $deal->id }}</span></td>
                        <td>{{ $deal->name }}</td>
                        <td>{{ $deal->pipeline?->label ?? '—' }}</td>
                        <td>{{ $deal->stage?->label ?? '—' }}</td>
                        <td>{{ $deal->amount ?? '—' }}</td>
                        <td>{{ $deal->owner?->name ?? '—' }}</td>
                        <td>{{ $deal->updated_at?->format('M d, Y') }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.deals.show', $deal) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm deals')
                                <a href="{{ route('crm.hubspot.deals.edit', $deal) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm deals')
                                <form action="{{ route('crm.hubspot.deals.destroy', $deal) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this deal?');">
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
                        <td colspan="8" class="text-center py-4 text-muted">No deals found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($deals->hasPages())
        <div class="mt-3">
            {{ $deals->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

