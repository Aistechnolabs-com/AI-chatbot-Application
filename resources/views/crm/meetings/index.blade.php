@extends('layouts.master')

@section('title', 'Meetings')

@section('content')

    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">Meetings Management</h4>
            <p class="text-muted mb-0">Schedule and manage client meetings and appointments</p>
        </div>
        @can('create meetings')
        <a href="{{ route('crm.meetings.create') }}" class="btn btn-primary btn-sm text-nowrap">
            <i class="mdi mdi-plus me-2"></i> New Meeting
        </a>
        @endcan
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-warning text-white border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1 text-white">Total Meetings</h6>
                            <h3 class="mb-0 text-white">{{ $meetings->total() }}</h3>
                        </div>
                        <i class="mdi mdi-calendar-multiple fs-1 opacity-75 text-white"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-info text-white border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1 text-white">Scheduled</h6>
                            <h3 class="mb-0 text-white">{{ $stats['scheduled'] ?? 0 }}</h3>
                        </div>
                        <i class="mdi mdi-clock fs-1 opacity-75 text-white"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-success text-white border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1 text-white">Completed</h6>
                            <h3 class="mb-0 text-white">{{ $stats['completed'] ?? 0 }}</h3>
                        </div>
                        <i class="mdi mdi-check-circle fs-1 opacity-75 text-white"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-danger text-white border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="card-title mb-1 text-white">Cancelled</h6>
                            <h3 class="mb-0 text-white">{{ $stats['cancelled'] ?? 0 }}</h3>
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
            <form method="GET" action="{{ route('crm.meetings.index') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-lg-3">
                        <label for="search" class="form-label">Search Meetings</label>
                        <input type="text" id="search" name="search" class="form-control form-control-sm"
                            placeholder="Search by title, description..." value="{{ request('search') }}">
                    </div>
                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select form-select-sm">
                            <option value="">All Status</option>
                            <option value="scheduled" {{ request('status') == 'scheduled' ? 'selected' : '' }}>Scheduled
                            </option>
                            <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed
                            </option>
                            <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>Cancelled
                            </option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                        <label for="type" class="form-label">Meeting Type</label>
                        <select name="type" id="type" class="form-select form-select-sm">
                            <option value="">All Types</option>
                            <option value="in_person" {{ request('type') == 'in_person' ? 'selected' : '' }}>In Person
                            </option>
                            <option value="video_call" {{ request('type') == 'video_call' ? 'selected' : '' }}>Video Call
                            </option>
                            <option value="phone_call" {{ request('type') == 'phone_call' ? 'selected' : '' }}>Phone Call
                            </option>
                            <option value="calendly_alliance" {{ request('type') == 'calendly_alliance' ? 'selected' : '' }}>
                                Calendly (Alliance)</option>
                            <option value="calendly_ais" {{ request('type') == 'calendly_ais' ? 'selected' : '' }}>Calendly
                                (AIS)</option>

                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                        <label for="department_id" class="form-label">Department</label>
                        <select name="department_id" id="department_id" class="form-select form-select-sm">
                            <option value="">All Departments</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                    {{ $department->department_name }} ({{ $department->company->company_name }})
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
                            <a href="{{ route('crm.meetings.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="mdi mdi-refresh me-1"></i> Clear
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Meetings Table -->
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 60px;">Meeting ID</th>
                    <th>Meeting Title</th>
                    <th>Client</th>
                    <th>Assignees</th>
                    <th>Type</th>
                    <th>Date & Time</th>
                <th>Department</th>
                    <th>Status</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($meetings as $meeting)
                    <tr>
                        <td class="text-center">
                            <span class="badge bg-secondary">{{ $meeting->id }}</span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center">
                                <i class="mdi mdi-calendar me-2 text-warning"></i>
                                <div>
                                    <h6 class="mb-0">
                                        <a href="{{ route('crm.meetings.show', $meeting) }}" class="text-decoration-none">
                                            {{ $meeting->title }}
                                        </a>
                                    </h6>
                                    @if ($meeting->description)
                                        <small class="text-muted">{{ Str::limit($meeting->description, 50) }}</small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($meeting->client)
                                <div class="d-flex align-items-center">
                                    <i class="mdi mdi-account me-1 text-success"></i>
                                    <a href="{{ route('crm.clients.show', $meeting->client) }}" class="text-decoration-none">
                                        {{ $meeting->client->full_name }}
                                    </a>
                                </div>
                            @else
                                <span class="text-muted">
                                    <i class="mdi mdi-account-off me-1"></i>No client
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($meeting->users && $meeting->users->count() > 0)
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($meeting->users->take(3) as $assignedUser)
                                        <span
                                            class="badge {{ $assignedUser->pivot->role === 'organizer' ? 'bg-primary' : 'bg-secondary' }}"
                                            title="{{ $assignedUser->name }} - {{ ucfirst($assignedUser->pivot->role) }}">
                                            <i class="mdi mdi-account me-1"></i>{{ Str::limit($assignedUser->name, 12) }}
                                        </span>
                                    @endforeach
                                    @if($meeting->users->count() > 3)
                                        <span class="badge bg-info" title="{{ $meeting->users->count() - 3 }} more assignees">
                                            +{{ $meeting->users->count() - 3 }}
                                        </span>
                                    @endif
                                </div>
                            @else
                                <span class="text-muted">
                                    <i class="mdi mdi-account-off me-1"></i>Not assigned
                                </span>
                            @endif
                        </td>
                        <td>
                            @if ($meeting->type == 'in_person')
                                <span class="badge bg-primary">
                                    <i class="mdi mdi-account-group me-1"></i>In Person
                                </span>
                            @elseif($meeting->type == 'video_call')
                                <span class="badge bg-info">
                                    <i class="mdi mdi-video me-1"></i>Video Call
                                </span>
                            @elseif($meeting->type == 'phone_call')
                                <span class="badge bg-success">
                                    <i class="mdi mdi-phone me-1"></i>Phone Call
                                </span>
                            @else
                                <span class="badge bg-secondary">
                                    <i class="mdi mdi-help-circle me-1"></i>{{ ucfirst(str_replace('_', ' ', $meeting->type)) }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <div>
                                <div class="mb-1">
                                    <i class="mdi mdi-calendar-clock me-1 text-primary"></i>
                                    <strong>{{ $meeting->formatted_start_time }}</strong>
                                </div>
                                @if ($meeting->duration)
                                    <small class="text-muted">
                                        <i class="mdi mdi-clock-outline me-1"></i>
                                        {{ $meeting->duration }} minutes
                                    </small>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($meeting->department)
                                <span class="badge bg-light text-dark">
                                    <i class="mdi mdi-domain me-1"></i> {{ $meeting->department->department_name }}
                                </span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($meeting->status == 'scheduled')
                                <span class="badge bg-info">
                                    <i class="mdi mdi-clock me-1"></i>Scheduled
                                </span>
                            @elseif($meeting->status == 'completed')
                                <span class="badge bg-success">
                                    <i class="mdi mdi-check-circle me-1"></i>Completed
                                </span>
                            @elseif($meeting->status == 'cancelled')
                                <span class="badge bg-danger">
                                    <i class="mdi mdi-close-circle me-1"></i>Cancelled
                                </span>
                            @else
                                <span class="badge bg-secondary">
                                    <i class="mdi mdi-help-circle me-1"></i>{{ ucfirst($meeting->status) }}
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
                                    @can('view meetings')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('crm.meetings.show', $meeting) }}">
                                            <i class="mdi mdi-eye me-2"></i>View
                                        </a>
                                    </li>
                                    @endcan
                                    @can('edit meetings')
                                    <li>
                                        <a class="dropdown-item" href="{{ route('crm.meetings.edit', $meeting) }}">
                                            <i class="mdi mdi-pencil me-2"></i>Edit
                                        </a>
                                    </li>
                                    @endcan
                                    @can('delete meetings')
                                    <li>
                                        <hr class="dropdown-divider mr-0">
                                    </li>
                                    <li>
                                        <form action="{{ route('crm.meetings.destroy', $meeting) }}" method="POST"
                                            class="d-inline w-100"
                                            onsubmit="return confirm('Are you sure you want to delete this meeting? This action cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="mdi mdi-delete me-2"></i>Delete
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
                        <td colspan="8" class="text-center py-4">
                            <div class="text-muted">
                                <i class="mdi mdi-calendar-off fs-1 mb-3"></i>
                                <h6>No meetings found</h6>
                                <p class="mb-0">Create your first meeting to get started.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if ($meetings->hasPages())
        <div>
            {{ $meetings->links('pagination::bootstrap-5') }}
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
                            Manage your meetings and related CRM data efficiently.
                        </p>
                    </div>
                    <div class="col-md-4 text-md-end">
                        <a href="{{ route('crm.clients.index') }}" class="btn btn-outline-success btn-sm me-2 mb-3">
                            <i class="mdi mdi-account-group me-2"></i>Manage Clients
                        </a>
                        <!-- <a href="{{ route('crm.leads.index') }}" class="btn btn-outline-info btn-sm me-2 mb-3">
                            <i class="mdi mdi-target me-2"></i>Manage Leads
                        </a> -->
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
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    </script>
@endpush