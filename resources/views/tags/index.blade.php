@extends('layouts.master')

@section('title', 'Tags Management')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">Tags Management</h4>
            <p class="text-muted small mb-0">Manage tags for AI-assisted conversation classification</p>
        </div>
        @can('create tags')
        <a href="{{ route('crm.tags.create') }}" class="btn btn-primary">
            <i class="mdi mdi-plus me-1"></i>Create New Tag
        </a>
        @endcan
    </div>
    <div class="row">
        <div class="col-12">
            <!-- Success/Error Messages -->
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="mdi mdi-alert me-2"></i>{{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Statistics Cards -->
            <div class="row mb-4 g-3">
                <div class="col-12 col-sm-6 col-lg-6 col-xl-4">
                    <div class="card bg-warning text-white border-0 h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1 text-white" style="font-size: 11px;">Total
                                        Tags</h6>
                                    <h3 class="mb-0 text-white">{{ $statistics['total'] }}</h3>
                                </div>
                                <i class="mdi mdi-tag-multiple opacity-75 text-white fs-1" style="font-size: 24px;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-6 col-xl-4">
                    <div class="card bg-info text-white border-0 h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1 text-white" style="font-size: 11px;">Active
                                        Tags</h6>
                                    <h3 class="mb-0 text-white">{{ $statistics['active'] }}</h3>
                                </div>
                                <i class="mdi mdi-check-circle opacity-75 text-white fs-1" style="font-size: 24px;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-6 col-xl-4">
                    <div class="card bg-success text-white border-0 h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1 text-white" style="font-size: 11px;">
                                        Inactive Tags</h6>
                                    <h3 class="mb-0 text-white">{{ $statistics['inactive'] }}</h3>
                                </div>
                                <i class="mdi mdi-cancel opacity-75 text-white fs-1" style="font-size: 24px;"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                    <div class="card bg-danger text-white border-0 h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <h6 class="card-title mb-1 text-white" style="font-size: 11px;">My Tags
                                    </h6>
                                    <h3 class="mb-0 text-white">{{ $statistics['my_tags'] }}</h3>
                                </div>
                                <i class="mdi mdi-account-check opacity-75 text-white fs-1" style="font-size: 24px;"></i>
                            </div>
                        </div>
                    </div>
                </div> -->
            </div>

            <!-- Main Card -->
            <!-- Search and Filter Form -->
            <div class="card border-0 mb-4">
                <div class="card-body">

                    <h6 class="card-title mb-3">
                        <i class="mdi mdi-filter me-2 text-primary"></i>
                        Search &amp; Filter
                    </h6>
                    <form method="GET" action="{{ route('crm.tags.index') }}">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Search Tags</label>
                                <input type="text" name="search" class="form-control form-control-sm"
                                    placeholder="Search by name or description..." value="{{ request('search') }}">
                            </div>

                            <div class="col-md-2">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select form-select-sm">
                                    <option value="">All Status</option>
                                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                        Active</option>
                                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                        Inactive</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select form-select-sm">
                                    <option value="all">All Departments</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" {{ (isset($departmentId) && $departmentId == $dept->id) ? 'selected' : '' }}>
                                            {{ $dept->department_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <label class="form-label d-none d-lg-block">&nbsp;</label>
                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="mdi mdi-filter me-1"></i>Filter
                                    </button>
                                    <a href="{{ route('crm.tags.index') }}" class="btn btn-outline-secondary btn-sm">
                                        <i class="mdi mdi-refresh"></i>Reset
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>


                </div>
            </div>
            <!-- Tags Table -->
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Tag Name</th>
                            <th>Department</th>
                            <th>Description</th>
                            <th>Color</th>
                            <th>Created By</th>
                            <th>Status</th>
                            <th>Conversations</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tags as $tag)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-0">
                                                <span class="badge" style="background-color: {{ $tag->color }}; color: white;">
                                                    <i class="mdi mdi-tag me-1"></i>{{ $tag->name }}
                                                </span>
                                            </h6>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($tag->department)
                                        <span class="badge bg-light text-dark">
                                            <i class="mdi mdi-domain me-1"></i>{{ $tag->department->department_name }}
                                        </span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <p class="mb-0 text-muted" style="font-size: 13px;">
                                        {{ Str::limit($tag->description, 60) }}
                                    </p>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div
                                            style="width: 24px; height: 24px; background-color: {{ $tag->color }}; border-radius: 4px; border: 1px solid #dee2e6;">
                                        </div>
                                        <span class="small text-muted">{{ $tag->color }}</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <i class="mdi mdi-account-circle text-muted me-2" style="font-size: 20px;"></i>
                                        <span>{{ $tag->creator->name ?? 'N/A' }}</span>
                                    </div>
                                </td>
                                <td>
                                    @if ($tag->is_active)
                                        <span class="badge bg-success">
                                            <i class="mdi mdi-check-circle me-1"></i>Active
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            <i class="mdi mdi-cancel me-1"></i>Inactive
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info">
                                        {{ $tag->conversations_count }} conversations
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex gap-2 justify-content-end">
                                        @can('view tags')
                                        <a href="{{ route('crm.tags.show', $tag) }}" class="btn btn-sm btn-outline-info"
                                            title="View Details">
                                            <i class="mdi mdi-eye"></i>
                                        </a>
                                        @endcan
                                        @can('edit tags')
                                        <a href="{{ route('crm.tags.edit', $tag) }}" class="btn btn-sm btn-outline-primary"
                                            title="Edit">
                                            <i class="mdi mdi-pencil"></i>
                                        </a>
                                        <form action="{{ route('crm.tags.toggle-status', $tag) }}" method="POST"
                                            class="d-inline">
                                            @csrf
                                            <button type="submit"
                                                class="btn btn-sm btn-outline-{{ $tag->is_active ? 'warning' : 'success' }}"
                                                title="{{ $tag->is_active ? 'Deactivate' : 'Activate' }}">
                                                <i class="mdi mdi-{{ $tag->is_active ? 'pause-circle' : 'play-circle' }}"></i>
                                            </button>
                                        </form>
                                        @endcan
                                        @can('delete tags')
                                        <form action="{{ route('crm.tags.destroy', $tag) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Are you sure you want to delete this tag?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="mdi mdi-delete"></i>
                                            </button>
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="mdi mdi-tag-off" style="font-size: 48px;"></i>
                                        <p class="mt-3 mb-0">No tags found</p>
                                        <p class="small">Create your first tag to get started</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if ($tags->hasPages())
                <div class="mt-4">
                    {{ $tags->links() }}
                </div>
            @endif
        </div>
    </div>


    <style>
        .icon-shape {
            transition: all 0.3s ease;
        }

        .card:hover .icon-shape {
            transform: scale(1.1);
        }

        .table> :not(caption)>*>* {
            padding: 1rem 0.75rem;
        }

        .btn-group .btn {
            border-radius: 0;
        }

        .btn-group .btn:first-child {
            border-top-left-radius: 0.25rem;
            border-bottom-left-radius: 0.25rem;
        }

        .btn-group .btn:last-child {
            border-top-right-radius: 0.25rem;
            border-bottom-right-radius: 0.25rem;
        }
    </style>
@endsection