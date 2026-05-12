@extends('layouts.master')

@section('title', 'Labels Management')

@section('content')
    <style>
        .label-stats-card {
            height: 100%;
            min-height: 120px;
        }
    </style>
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                        <div>
                            <h4 class="card-title mb-1">Labels Management</h4>
                            <p class="text-muted mb-0">Create and manage global and individual labels for filtering
                                conversations</p>
                        </div>
                        @can('create labels')
                        <a href="{{ route('crm.labels.create') }}" class="btn btn-primary">
                            <i class="mdi mdi-plus me-2"></i>Create Label
                        </a>
                        @endcan
                    </div>

                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Statistics Cards -->
                    <div class="row mb-4 g-3">
                        <div class="col-lg-3 col-sm-6">
                            <div class="card bg-primary text-white label-stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Total Labels</h6>
                                            <h3 class="mb-0 mt-2">{{ $stats['total'] }}</h3>
                                        </div>
                                        <i class="mdi mdi-label-multiple mdi-36px"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="card bg-success text-white label-stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Global Labels</h6>
                                            <h3 class="mb-0 mt-2">{{ $stats['global'] }}</h3>
                                        </div>
                                        <i class="mdi mdi-earth mdi-36px"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="card bg-info text-white label-stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Individual Labels</h6>
                                            <h3 class="mb-0 mt-2">{{ $stats['individual'] }}</h3>
                                        </div>
                                        <i class="mdi mdi-account mdi-36px"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-sm-6">
                            <div class="card bg-warning text-white label-stats-card">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">My Labels</h6>
                                            <h3 class="mb-0 mt-2">{{ $stats['my_labels'] }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-star mdi-36px"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Filters -->
                    <div class="card border-0 mb-4">
                        <div class="card-body">
                            <h6 class="card-title mb-3">
                                <i class="mdi mdi-filter me-2 text-primary"></i>
                                Search &amp; Filter
                            </h6>
                            <form method="GET" action="{{ route('crm.labels.index') }}">
                                <div class="row g-3">
                                    <div class="col-md-5">
                                        <label for="search" class="form-label">Search Labels</label>
                                        <input type="text" name="search" id="search" class="form-control form-control-sm"
                                            placeholder="Search by name or description..." value="{{ request('search') }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label for="type" class="form-label">Filter by Type</label>
                                        <select name="type" id="type" class="form-select form-select-sm">
                                            <option value="">All Labels</option>
                                            <option value="global" {{ request('type') == 'global' ? 'selected' : '' }}>Global
                                                Only</option>
                                            <option value="individual" {{ request('type') == 'individual' ? 'selected' : '' }}>Individual Only</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="department_id" class="form-label">Filter by Department</label>
                                        <select name="department_id" id="department_id" class="form-select form-select-sm">
                                            <option value="all">All Departments</option>
                                            @foreach($departments as $dept)
                                                <option value="{{ $dept->id }}" {{ (isset($departmentId) && $departmentId == $dept->id) ? 'selected' : '' }}>
                                                    {{ $dept->department_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <label class="form-label d-none d-lg-block">&nbsp;</label>
                                        <div class="d-flex gap-2 w-100">
                                            <button type="submit" class="btn btn-sm btn-primary">
                                                <i class="mdi mdi-filter me-1"></i>Filter
                                            </button>
                                            <a href="{{ route('crm.labels.index') }}"
                                                class="btn btn-outline-secondary btn-sm">
                                                <i class="mdi mdi-refresh"></i>Reset
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Labels Table -->
                    @if($labels->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Label</th>
                                        <th>Type</th>
                                        <th>Department</th>
                                        <th>Description</th>
                                        <th>Usage</th>
                                        <th>Created By</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($labels as $label)
                                        <tr>
                                            <td>
                                                <span class="badge"
                                                    style="background-color: {{ $label->color }}; color: white; font-size: 13px;">
                                                    <i class="mdi mdi-label"></i> {{ $label->name }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($label->is_global)
                                                    <span class="badge bg-success">
                                                        <i class="mdi mdi-earth"></i> Global
                                                    </span>
                                                @else
                                                    <span class="badge bg-info">
                                                        <i class="mdi mdi-account"></i> Individual
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($label->departments->count() > 0)
                                                    <div class="d-flex flex-wrap gap-1">
                                                        @foreach($label->departments->take(2) as $dept)
                                                            <span class="badge bg-light text-dark">
                                                                <i class="mdi mdi-domain"></i> {{ $dept->department_name }}
                                                            </span>
                                                        @endforeach
                                                        @if($label->departments->count() > 2)
                                                            <span class="badge bg-secondary" title="{{ $label->departments->skip(2)->pluck('department_name')->join(', ') }}">
                                                                +{{ $label->departments->count() - 2 }} more
                                                            </span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="text-muted small">— (All)</span>
                                                @endif
                                            </td>
                                            <td>
                                                <small
                                                    class="text-muted">{{ Str::limit($label->description, 50) ?: 'No description' }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">{{ $label->usage_count }} uses</span>
                                            </td>
                                            <td>
                                                <small>{{ $label->creator->name }}</small>
                                            </td>
                                            <td>
                                                <span class="badge {{ $label->is_active ? 'bg-success' : 'bg-danger' }}">
                                                    {{ $label->is_active ? 'Active' : 'Inactive' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    @can('view labels')
                                                        <a href="{{ route('crm.labels.show', $label) }}"
                                                            class="btn btn-sm btn-inverse-info" title="View">
                                                            <i class="mdi mdi-eye"></i>
                                                        </a>
                                                    @endcan
                                                    @can('edit labels')
                                                        @if($label->created_by == auth()->id() || auth()->user()->isSuperAdmin())
                                                        <a href="{{ route('crm.labels.edit', $label) }}"
                                                            class="btn btn-sm btn-inverse-primary" title="Edit">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                        <form action="{{ route('crm.labels.toggle-status', $label) }}" method="POST"
                                                            class="d-inline">
                                                            @csrf
                                                            <button type="submit"
                                                                class="btn btn-sm {{ $label->is_active ? 'btn-inverse-warning' : 'btn-inverse-success' }}"
                                                                title="{{ $label->is_active ? 'Deactivate' : 'Activate' }}">
                                                                <i class="mdi {{ $label->is_active ? 'mdi-pause' : 'mdi-play' }}"></i>
                                                            </button>
                                                        </form>
                                                        @endif
                                                    @endcan
                                                    @can('delete labels')
                                                        @if($label->created_by == auth()->id() || auth()->user()->isSuperAdmin())
                                                        <form action="{{ route('crm.labels.destroy', $label) }}" method="POST"
                                                            class="d-inline"
                                                            onsubmit="return confirm('Are you sure you want to delete this label?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-inverse-danger" title="Delete">
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        </form>
                                                        @endif
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $labels->links() }}
                        </div>
                    @else
                        <div class="alert alert-info text-center">
                            <i class="mdi mdi-information-outline mdi-24px mb-2"></i>
                            <h5>No Labels Found</h5>
                            <p class="mb-3">Create your first label to start organizing conversations.</p>
                            <a href="{{ route('crm.labels.create') }}" class="btn btn-primary">
                                <i class="mdi mdi-plus me-2"></i>Create Your First Label
                            </a>
                        </div>
                    @endif

                    <!-- Help Section -->
                    <div class="alert alert-light border mt-4">
                        <h6 class="alert-heading">
                            <i class="mdi mdi-help-circle-outline me-2"></i>About Labels
                        </h6>
                        <div class="row">
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Global Labels:</strong></p>
                                <ul class="mb-3">
                                    <li>Visible to all users (Super Admin, Admin, Agents)</li>
                                    <li>Can be assigned to any conversation</li>
                                    <li>Everyone can see these labels on conversations</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-2"><strong>Individual Labels:</strong></p>
                                <ul class="mb-3">
                                    <li>Only visible to you (the creator)</li>
                                    <li>Personal organization tool</li>
                                    <li>Other users won't see your individual labels</li>
                                </ul>
                            </div>
                        </div>
                        <p class="mb-0"><strong>Note:</strong> Labels are used for filtering conversations only. Unlike
                            tags, they don't affect AI responses.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
