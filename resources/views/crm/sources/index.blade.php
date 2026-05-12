@extends('layouts.master')

@section('title', 'Lead Sources')

@section('content')
<!-- Header Section -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="card-title mb-1">Lead Sources Management</h4>
        <p class="text-muted mb-0">Manage lead sources and track where your leads come from</p>
    </div>
    <a href="{{ route('crm.sources.create') }}" class="btn btn-primary btn-sm text-nowrap">
        <i class="mdi mdi-plus me-2"></i> New Source
    </a>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
        <div class="card bg-primary text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Total Sources</h6>
                        <h3 class="mb-0 text-white">{{ $stats['total'] ?? 0 }}</h3>
                    </div>
                    <i class="mdi mdi-source-branch fs-1 opacity-75 text-white"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
        <div class="card bg-success text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Active Sources</h6>
                        <h3 class="mb-0 text-white">{{ $stats['active'] ?? 0 }}</h3>
                    </div>
                    <i class="mdi mdi-check-circle fs-1 opacity-75 text-white"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
        <div class="card bg-warning text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Inactive Sources</h6>
                        <h3 class="mb-0 text-white">{{ $stats['inactive'] ?? 0 }}</h3>
                    </div>
                    <i class="mdi mdi-pause-circle fs-1 opacity-75 text-white"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
        <div class="card bg-info text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">This Month</h6>
                        <h3 class="mb-0 text-white">{{ $stats['this_month'] ?? 0 }}</h3>
                    </div>
                    <i class="mdi mdi-calendar-month fs-1 opacity-75 text-white"></i>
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
        <form method="GET" action="{{ route('crm.sources.index') }}">
            <div class="row g-3">
                <div class="col-12 col-md-6 col-lg-3">
                    <label for="search" class="form-label">Search Sources</label>
                    <input type="text" id="search" name="search" class="form-control form-control-sm"
                        placeholder="Search by name, description..." value="{{ request('search') }}">
                </div>
                <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label for="type" class="form-label">Source Type</label>
                    <select name="type" id="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        <option value="website" {{ request('type') == 'website' ? 'selected' : '' }}>Website</option>
                        <option value="social_media" {{ request('type') == 'social_media' ? 'selected' : '' }}>Social
                            Media
                        </option>
                        <option value="referral" {{ request('type') == 'referral' ? 'selected' : '' }}>Referral</option>
                        <option value="cold_call" {{ request('type') == 'cold_call' ? 'selected' : '' }}>Cold Call
                        </option>
                        <option value="email" {{ request('type') == 'email' ? 'selected' : '' }}>
                            Email</option>
                        <option value="event" {{ request('type') == 'event' ? 'selected' : '' }}>
                            Event</option>
                        <option value="advertisement" {{ request('type') == 'advertisement' ? 'selected' : '' }}>
                            Advertisement</option>
                        <option value="other" {{ request('type') == 'other' ? 'selected' : '' }}>
                            Other</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                    <label for="status" class="form-label">Status</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>
                            Active</option>
                        <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>
                            Inactive</option>
                    </select>
                </div>
                <div class="col-12 col-md-12 col-lg-3">
                    <label class="form-label d-none d-lg-block">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-magnify me-1"></i> Search
                        </button>
                        <a href="{{ route('crm.sources.index') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="mdi mdi-refresh me-1"></i> Clear
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Sources Table -->
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th class="text-center" style="width: 60px;">S.No</th>
                <th>Source Name</th>
                <th>Type</th>
                <th>Platform</th>
                <th>Status</th>
                <th class="text-center" style="width: 200px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($sources as $source)
            <tr>
                <td class="text-center">
                    <span class="badge bg-secondary">{{ $source->id }}</span>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-source-branch me-2 text-primary"></i>
                        <div>
                            <h6 class="mb-0">
                                <a href="{{ route('crm.sources.show', $source) }}" class="text-decoration-none">
                                    {{ $source->name }}
                                </a>
                            </h6>
                            @if ($source->description)
                            <small class="text-muted">{{ Str::limit($source->description, 50) }}</small>
                            @endif
                        </div>
                    </div>
                </td>
                <td>
                    @if ($source->type == 'website')
                    <span class="badge bg-info">
                        <i class="mdi mdi-web me-1"></i>Website
                    </span>
                    @elseif($source->type == 'social_media')
                    <span class="badge bg-primary">
                        <i class="mdi mdi-share-variant me-1"></i>Social Media
                    </span>
                    @elseif($source->type == 'referral')
                    <span class="badge bg-success">
                        <i class="mdi mdi-account-multiple me-1"></i>Referral
                    </span>
                    @elseif($source->type == 'cold_call')
                    <span class="badge bg-warning text-dark">
                        <i class="mdi mdi-phone me-1"></i>Cold Call
                    </span>
                    @elseif($source->type == 'email')
                    <span class="badge bg-info">
                        <i class="mdi mdi-email me-1"></i>Email
                    </span>
                    @elseif($source->type == 'event')
                    <span class="badge bg-primary">
                        <i class="mdi mdi-calendar me-1"></i>Event
                    </span>
                    @elseif($source->type == 'advertisement')
                    <span class="badge bg-warning text-dark">
                        <i class="mdi mdi-bullhorn me-1"></i>Advertisement
                    </span>
                    @else
                    <span class="badge bg-secondary">
                        <i class="mdi mdi-help-circle me-1"></i>{{ ucfirst(str_replace('_', ' ', $source->type)) }}
                    </span>
                    @endif
                </td>
                <td>
                    @if ($source->platform)
                    <span class="badge bg-secondary">{{ ucfirst($source->platform) }}</span>
                    @else
                    <span class="text-muted">
                        <i class="mdi mdi-minus me-1"></i>Not specified
                    </span>
                    @endif
                </td>
                <td>
                    @if ($source->is_active)
                    <span class="badge bg-success">
                        <i class="mdi mdi-check-circle me-1"></i>Active
                    </span>
                    @else
                    <span class="badge bg-secondary">
                        <i class="mdi mdi-pause-circle me-1"></i>Inactive
                    </span>
                    @endif
                </td>
                <td>
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="mdi mdi-dots-horizontal"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li>
                                <a class="dropdown-item" href="{{ route('crm.sources.show', $source) }}">
                                    <i class="mdi mdi-eye me-2"></i>View
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('crm.sources.edit', $source) }}">
                                    <i class="mdi mdi-pencil me-2"></i>Edit
                                </a>
                            </li>
                            <li>
                                <form action="{{ route('crm.sources.toggle-status', $source) }}" method="POST"
                                    class="d-inline w-100">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="dropdown-item">
                                        <i class="mdi mdi-{{ $source->is_active ? 'pause' : 'play' }} me-2"></i>
                                        {{ $source->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            </li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li>
                                <form action="{{ route('crm.sources.destroy', $source) }}" method="POST"
                                    class="d-inline w-100"
                                    onsubmit="return confirm('Are you sure you want to delete this source? This action cannot be undone.')">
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
                <td colspan="6" class="text-center py-4">
                    <div class="text-muted">
                        <i class="mdi mdi-source-branch-off fs-1 mb-3"></i>
                        <h6>No sources found</h6>
                        <p class="mb-0">Create your first lead source to get started.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<!-- Pagination -->
@if ($sources->hasPages())
<div>
    {{ $sources->links('pagination::bootstrap-5') }}
</div>
@endif

<!-- Quick Actions -->
<div class="mt-4">
    <div class="card border-0 ">
        <div class="card-body">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <h6 class="mb-2">
                        <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                        Quick Actions
                    </h6>
                    <p class="text-muted mb-0">
                        Manage your lead sources and related CRM data efficiently.
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="{{ route('crm.leads.index') }}" class="btn btn-outline-info btn-sm me-2 mb-3">
                        <i class="mdi mdi-target me-2"></i>Manage Leads
                    </a>
                    <a href="{{ route('crm.clients.index') }}" class="btn btn-outline-success btn-sm me-2 mb-3">
                        <i class="mdi mdi-account-group me-2"></i>Manage Clients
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
