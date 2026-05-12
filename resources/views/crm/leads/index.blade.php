@extends('layouts.master')

@section('title', 'Leads')

@section('content')
    <!-- Header Section -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="card-title mb-1">Leads Management</h4>
                            <p class="text-muted mb-0">Track and manage your sales leads and opportunities</p>
                        </div>
                        <a href="{{ route('crm.leads.create') }}" class="btn btn-primary text-nowrap">
                            <i class="mdi mdi-plus me-2"></i> Add Lead
                        </a>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-info text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Leads</h6>
                                            <h3 class="mb-0 text-white">{{ $leads->total() }}</h3>
                                        </div>
                                        <i class="mdi mdi-target fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-success text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Won Leads</h6>
                                            <h3 class="mb-0 text-white">{{ $stats['won'] ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-trophy fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-warning text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Active Leads</h6>
                                            <h3 class="mb-0 text-white">{{ $stats['active'] ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-clock fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-danger text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Lost Leads</h6>
                                            <h3 class="mb-0 text-white">{{ $stats['lost'] ?? 0 }}</h3>
                                        </div>
                                        <i class="mdi mdi-close-circle fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter Form -->
                    <div class="card border-0 mb-4">
                        <div class="card-body">
                            <h6 class="card-title mb-3">
                                <i class="mdi mdi-filter me-2 text-primary"></i>
                                Search & Filter
                            </h6>
                            <form method="GET" action="{{ route('crm.leads.index') }}">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                                        <label for="search" class="form-label">Search Leads</label>
                                            <input type="text" id="search" name="search" class="form-control form-control-sm"
                                                placeholder="Search by client name, project..."
                                                value="{{ request('search') }}">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                                        <label for="status" class="form-label">Status</label>
                                            <select name="status" id="status" class="form-select form-select-sm">
                                                <option value="">All Status</option>
                                                <option value="new" {{ request('status') == 'new' ? 'selected' : '' }}>
                                                    New</option>
                                                <option value="contacted"
                                                    {{ request('status') == 'contacted' ? 'selected' : '' }}>Contacted
                                                </option>
                                                <option value="qualified"
                                                    {{ request('status') == 'qualified' ? 'selected' : '' }}>Qualified
                                                </option>
                                                <option value="proposal_sent"
                                                    {{ request('status') == 'proposal_sent' ? 'selected' : '' }}>Proposal
                                                    Sent</option>
                                                <option value="negotiation"
                                                    {{ request('status') == 'negotiation' ? 'selected' : '' }}>Negotiation
                                                </option>
                                                <option value="won" {{ request('status') == 'won' ? 'selected' : '' }}>
                                                    Won</option>
                                                <option value="lost" {{ request('status') == 'lost' ? 'selected' : '' }}>
                                                    Lost</option>
                                            </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                                        <label for="source" class="form-label">Source</label>
                                            <select name="source_id" id="source" class="form-select form-select-sm">
                                                <option value="">All Sources</option>
                                                @foreach (\App\Models\Source::orderBy('name')->get() as $source)
                                                    <option value="{{ $source->id }}"
                                                        {{ request('source_id') == $source->id ? 'selected' : '' }}>
                                                        {{ $source->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                    </div>
                                    <div class="col-12 col-md-12 col-lg-3">
                                        <label class="form-label d-none d-lg-block">&nbsp;</label>
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="mdi mdi-magnify me-1"></i> Search
                                                </button>
                                                <a href="{{ route('crm.leads.index') }}" class="btn btn-outline-secondary btn-sm">
                                                    <i class="mdi mdi-refresh me-1"></i> Clear
                                                </a>
                                            </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Leads Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">S.No</th>
                                    <th>Client</th>
                                    <th>Project Summary</th>
                                    <th>Status</th>
                                    <th>Source</th>
                                    <th>Created</th>
                                    <th class="text-center" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($leads as $lead)
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $lead->id }}</span>
                                        </td>
                                        <td>
                                            @if ($lead->client)
                                                <div class="d-flex align-items-center">
                                                    <i class="mdi mdi-account me-2 text-success"></i>
                                                    <div>
                                                        <h6 class="mb-0">
                                                            <a href="{{ route('crm.clients.show', $lead->client) }}"
                                                                class="text-decoration-none">
                                                                {{ $lead->client->full_name }}
                                                            </a>
                                                        </h6>
                                                        <small class="text-muted">{{ $lead->client->email }}</small>
                                                    </div>
                                                </div>
                                            @else
                                                <span class="text-muted">
                                                    <i class="mdi mdi-account-off me-1"></i>No client assigned
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($lead->project_summary)
                                                <div>
                                                    <h6 class="mb-1">{{ Str::limit($lead->project_summary, 40) }}</h6>
                                                    {{-- @if (strlen($lead->project_summary) > 40)
                                                        <small
                                                            class="text-muted">{{ Str::limit($lead->project_summary, 80) }}</small>
                                                    @endif --}}
                                                </div>
                                            @else
                                                <span class="text-muted">
                                                    <i class="mdi mdi-text-off me-1"></i>No summary
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($lead->status == 'won')
                                                <span class="badge bg-success">
                                                    <i class="mdi mdi-trophy me-1"></i>Won
                                                </span>
                                            @elseif($lead->status == 'lost')
                                                <span class="badge bg-danger">
                                                    <i class="mdi mdi-close-circle me-1"></i>Lost
                                                </span>
                                            @elseif($lead->status == 'new')
                                                <span class="badge bg-info">
                                                    <i class="mdi mdi-star me-1"></i>New
                                                </span>
                                            @elseif($lead->status == 'contacted')
                                                <span class="badge bg-primary">
                                                    <i class="mdi mdi-phone me-1"></i>Contacted
                                                </span>
                                            @elseif($lead->status == 'qualified')
                                                <span class="badge bg-warning text-dark">
                                                    <i class="mdi mdi-check-circle me-1"></i>Qualified
                                                </span>
                                            @elseif($lead->status == 'proposal_sent')
                                                <span class="badge bg-info">
                                                    <i class="mdi mdi-file-document me-1"></i>Proposal Sent
                                                </span>
                                            @elseif($lead->status == 'negotiation')
                                                <span class="badge bg-warning text-dark">
                                                    <i class="mdi mdi-handshake me-1"></i>Negotiation
                                                </span>
                                            @else
                                                <span class="badge bg-secondary">
                                                    <i
                                                        class="mdi mdi-help-circle me-1"></i>{{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($lead->source)
                                                <div class="d-flex align-items-center">
                                                    <i class="mdi mdi-source-branch me-1 text-primary"></i>
                                                    <span>{{ $lead->source->name }}</span>
                                                </div>
                                            @else
                                                <span class="text-muted">
                                                    <i class="mdi mdi-source-branch-off me-1"></i>No source
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <i class="mdi mdi-calendar me-1"></i>
                                                {{ $lead->created_at->format('M d, Y') }}
                                            </small>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-light btn-sm dropdown-toggle" type="button"
                                                    data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="mdi mdi-dots-horizontal"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('crm.leads.show', $lead) }}">
                                                            <i class="mdi mdi-eye me-2"></i>View
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('crm.leads.edit', $lead) }}">
                                                            <i class="mdi mdi-pencil me-2"></i>Edit
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form action="{{ route('crm.leads.destroy', $lead) }}" method="POST"
                                                            class="d-inline w-100"
                                                            onsubmit="return confirm('Are you sure you want to delete this lead? This action cannot be undone.')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger">
                                                                <i class="mdi mdi-delete me-2"></i>Delete
                                                            </button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="mdi mdi-target-off fs-1 mb-3"></i>
                                                <h6>No leads found</h6>
                                                <p class="mb-0">Create your first lead to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination bootstrap 5 -->
                    @if ($leads->hasPages())
                        <div class="mt-3">
                            {{ $leads->links('pagination::bootstrap-5') }}
                        </div>
                    @endif

                    <!-- Quick Actions -->
                    <div class="mt-4">
                        <div class="card border-0">
                            <div class="card-body">
                                <div class="row align-items-center g-3">
                                    <div class="col-md-8">
                                        <h6 class="mb-2">
                                            <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                            Quick Actions
                                        </h6>
                                        <p class="text-muted mb-0">
                                            Manage your leads and related CRM data efficiently.
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-md-end">
                                        <a href="{{ route('crm.clients.index') }}"
                                            class="btn btn-outline-success btn-sm me-2 mb-3">
                                            <i class="mdi mdi-account-group me-2"></i>Manage Clients
                                        </a>
                                        <a href="{{ route('crm.meetings.index') }}"
                                            class="btn btn-outline-warning btn-sm me-2 mb-3">
                                            <i class="mdi mdi-calendar me-2"></i>Schedule Meetings
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
@endsection

@push('scripts')
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
@endpush
