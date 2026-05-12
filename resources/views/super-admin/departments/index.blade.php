@extends('layouts.master')

@section('title', 'Department Management')

@php
    // Determine route prefix based on current route (manage.* or super-admin.*)
    $routePrefix = str_starts_with(request()->route()->getName(), 'manage.') ? 'manage' : 'super-admin';
    $isSuperAdmin = $routePrefix === 'super-admin';
@endphp

@section('content')
    <div class="container-fluid">
        <!-- Success/Error Messages -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Quick Actions & Filters -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h5 class="card-title mb-0">Department Management</h5>
                            </div>
                            <div class="col-md-6 text-md-end">
                                @can('create departments')
                                <a href="{{ route($routePrefix . '.departments.create') }}"
                                    class="btn btn-success mt-2 mt-md-0">
                                    <i class="mdi mdi-plus me-1"></i> Add Department
                                </a>
                                @endcan
                            </div>
                        </div>

                        <!-- Filters -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="card-title mb-3">
                                    <i class="mdi mdi-filter me-2 text-primary"></i>
                                    Search &amp; Filter
                                </h6>
                            </div>
                            <div class="col-12">
                                <form method="GET" action="{{ route($routePrefix . '.departments.index') }}" class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label">Company</label>
                                        <select name="company_id" class="form-select">
                                            <option value="">All Companies</option>
                                            @foreach($companies as $company)
                                                <option value="{{ $company->id }}" {{ request('company_id') == $company->id ? 'selected' : '' }}>
                                                    {{ $company->company_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="">All Status</option>
                                            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                                Active</option>
                                            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                                Inactive</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Search</label>
                                        <input type="text" name="search" class="form-control"
                                            placeholder="Search departments..." value="{{ request('search') }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">&nbsp;</label>
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="mdi mdi-filter me-1"></i> Filter Search
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Departments List -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        @if($departments->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-striped table-centered mb-0">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Department Name</th>
                                            <th>Company</th>
                                            <!-- <th>Status</th>
                                            <th>Created At</th> -->
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($departments as $key => $department)
                                            <tr>
                                                <td>
                                                    <strong>{{ $key + 1 }}</strong>
                                                </td>
                                                <td>
                                                    <strong>{{ $department->department_name }}</strong>
                                                    @if($department->description)
                                                        <br><small
                                                            class="text-muted">{{ Str::limit($department->description, 50) }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">{{ $department->company->company_name }}</span>
                                                </td>
                                                <!-- <td>
                                                    <span class="badge {{ $department->getStatusBadgeClass() }}">
                                                        {{ $department->getStatusText() }}
                                                    </span>
                                                </td> -->
                                                <!-- <td>
                                                    <span
                                                        class="text-muted">{{ $department->created_at->format('M d, Y h:i A') }}</span>
                                                </td> -->
                                                <td>
                                                    <div class="btns">
                                                        @can('view departments')
                                                        <a href="{{ route($routePrefix . '.departments.show', $department->id) }}"
                                                            class="btn btn-sm btn-outline-primary" title="View">
                                                            <i class="mdi mdi-eye"></i>
                                                        </a>
                                                        @endcan
                                                        @can('edit departments')
                                                        <a href="{{ route($routePrefix . '.departments.edit', $department->id) }}"
                                                            class="btn btn-sm btn-outline-success" title="Edit">
                                                            <i class="mdi mdi-pencil"></i>
                                                        </a>
                                                        @endcan
                                                        @can('delete departments')
                                                        <form
                                                            action="{{ route($routePrefix . '.departments.destroy', $department->id) }}"
                                                            method="POST" class="d-inline"
                                                            onsubmit="return confirm('Are you sure you want to delete this department?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                                title="Delete">
                                                                <i class="mdi mdi-delete"></i>
                                                            </button>
                                                        </form>
                                                        @endcan
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="mt-3">
                                {{ $departments->links() }}
                            </div>

                        @else
                            <div class="text-center py-5">
                                <i class="mdi mdi-office-building-outline mdi-72px text-muted"></i>
                                <h4 class="mt-3">No Departments Found</h4>
                                <p class="text-muted">
                                    Get started by adding your first department.
                                </p>
                                @can('create departments')
                                <a href="{{ route($routePrefix . '.departments.create') }}" class="btn btn-success btn-lg">
                                    <i class="mdi mdi-plus me-1"></i> Add Department
                                </a>
                                @endcan
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
