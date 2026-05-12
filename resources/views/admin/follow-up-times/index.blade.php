@extends('layouts.master')

@section('title', 'Follow-up Times Management')

@section('content')
<!-- Header Section -->
<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title mb-1">Follow-up Times Management</h4>
        <p class="text-muted mb-0">Configure follow-up time intervals for automated client follow-ups</p>
    </div>
    <div class="col-md-6 text-md-end mb-3">
        @can('create follow-up-times')
        <a href="{{ route('crm.follow-up-times.create') }}" class="btn btn-primary">
            <i class="mdi mdi-plus me-2"></i> Add Follow-up Time
        </a>
        @endcan
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4 g-3">
    <div class="col-12 col-sm-6 col-lg-6 col-xl-6 col-xxl-3">
        <div class="card bg-primary text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Total Times</h6>
                        <h3 class="mb-0">{{ $followUpTimes->count() }}</h3>
                    </div>
                    <i class="mdi mdi-clock-outline fs-1 opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-6 col-xl-6 col-xxl-3">
        <div class="card bg-success text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Active Times</h6>
                        <h3 class="mb-0">{{ $followUpTimes->where('is_active', true)->count() }}</h3>
                    </div>
                    <i class="mdi mdi-check-circle fs-1 opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-6 col-xl-6 col-xxl-3">
        <div class="card bg-warning text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Inactive Times</h6>
                        <h3 class="mb-0">{{ $followUpTimes->where('is_active', false)->count() }}</h3>
                    </div>
                    <i class="mdi mdi-pause-circle fs-1 opacity-75"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-6 col-xl-6 col-xxl-3">
        <div class="card bg-info text-white border-0 h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-1 text-white">Shortest Duration</h6>
                        <h3 class="mb-0">
                            @if($followUpTimes->where('is_active', true)->count() > 0)
                            {{ $followUpTimes->where('is_active', true)->sortBy('total_minutes')->first()->short_duration }}
                            @else
                            N/A
                            @endif
                        </h3>
                    </div>
                    <i class="mdi mdi-timer-sand fs-1 opacity-75"></i>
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
        <form method="GET" action="{{ route('crm.follow-up-times.index') }}">
            <div class="row g-3">
                <div class="col-12 col-sm-6 col-md-4 col-lg-4 col-xxl-3">
                    <div class="mb-3">
                        <label for="search" class="form-label">Search</label>
                        <input type="text" id="search" name="search" class="form-control form-control-sm"
                            placeholder="Search by title, key, or description..." value="{{ request('search') }}">
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-md-4 col-lg-4 col-xxl-3">
                    <div class="mb-3">
                        <label for="is_active" class="form-label">Status</label>
                        <select name="is_active" id="is_active" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="col-12 col-sm-12 col-md-4 col-lg-4 col-xxl-3">
                    <div class="mb-3">
                        <label class="form-label d-none d-md-block">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-magnify me-1"></i> Search
                            </button>
                            <a href="{{ route('crm.follow-up-times.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="mdi mdi-refresh me-1"></i> Clear
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Follow-up Times Table -->
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Order</th>
                        <th>Title</th>
                        <th>Key</th>
                        <th>Duration</th>
                        <th>Total Minutes</th>
                        <th>Status</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($followUpTimes as $time)
                    <tr>
                        <td>
                            <span class="badge bg-primary">{{ $time->order }}</span>
                        </td>
                        <td>
                            <h6 class="mb-0">{{ $time->title }}</h6>
                        </td>
                        <td>
                            <code class="text-muted">{{ $time->key }}</code>
                        </td>
                        <td>
                            <span class="text-muted">{{ $time->formatted_duration }}</span>
                        </td>
                        <td>
                            <span class="badge bg-info">{{ number_format($time->total_minutes) }} min</span>
                        </td>
                        <td>
                            @if($time->is_active)
                            <span class="badge bg-success">Active</span>
                            @else
                            <span class="badge bg-warning">Inactive</span>
                            @endif
                        </td>
                        <td>
                            <span class="text-muted">{{ Str::limit($time->description, 50) }}</span>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm dropdown-toggle" type="button"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="mdi mdi-dots-horizontal"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    @can('view follow-up-times')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('crm.follow-up-times.show', $time) }}">
                                            <i class="mdi mdi-eye me-2"></i>View
                                        </a>
                                    </li>
                                    @endcan
                                    @can('edit follow-up-times')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('crm.follow-up-times.edit', $time) }}">
                                            <i class="mdi mdi-pencil me-2"></i>Edit
                                        </a>
                                    </li>
                                    @endcan
                                    @can('delete follow-up-times')
                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li>
                                        <form action="{{ route('crm.follow-up-times.destroy', $time) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger"
                                                onclick="return confirm('Are you sure you want to delete this follow-up time?')">
                                                <i class="mdi mdi-delete me-2"></i> Delete
                                            </button>
                                        </form>
                                    </li>
                                    @endcan
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center py-5">
                            <div class="text-muted">
                                <i class="mdi mdi-clock-outline display-4 mb-3 d-block text-muted"></i>
                                <h5>No Follow-up Times Found</h5>
                                <p>Get started by creating your first follow-up time interval.</p>
                                @can('create follow-up-times')
                                <a href="{{ route('crm.follow-up-times.create') }}" class="btn btn-primary">
                                    <i class="mdi mdi-plus me-2"></i> Add Follow-up Time
                                </a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
</div>

<script>
function filterByStatus(status) {
    const url = new URL(window.location);
    if (status) {
        url.searchParams.set('is_active', status);
    } else {
        url.searchParams.delete('is_active');
    }
    window.location = url;
}
</script>
@endsection