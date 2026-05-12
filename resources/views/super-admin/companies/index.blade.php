@extends('layouts.master')

@section('title', 'Company Management')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Company Management</h4>
            </div>
        </div>
    </div>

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

    <!-- Quick Actions -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h5 class="card-title mb-0">
                                Quick Actions
                            </h5>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <a href="{{ route('super-admin.companies.create') }}" class="btn btn-success mt-2 mt-md-0">
                                <i class="mdi mdi-plus me-1"></i> Add Company
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Companies List -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    @if($companies->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-centered mb-0">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Company Name</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($companies as $company)
                                    <tr>
                                        <td>
                                            <strong>{{ $company->id }}</strong>
                                        </td>
                                        <td>
                                            <strong>{{ $company->company_name }}</strong>
                                        </td>
                                        <td>
                                            <span class="text-muted">{{ $company->created_at->setTimezone('Asia/Kolkata')->format('M d, Y h:i A') }}</span>
                                        </td>
                                        <td>
                                                <div class="btn-group" role="group" style="gap: 5%;">
                                                    <a href="{{ route('super-admin.companies.edit', $company->id) }}"
                                                       class="btn btn-sm btn-outline-success" title="Edit">
                                                        <i class="mdi mdi-pencil"></i>
                                                    </a>
                                                    <form action="{{ route('super-admin.companies.destroy', $company->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this company?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                            <i class="mdi mdi-delete"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="mt-3">
                            {{ $companies->links() }}
                        </div>

                    @else
                        <div class="text-center py-5">
                            <i class="mdi mdi-office-building mdi-72px text-muted"></i>
                            <h4 class="mt-3">
                                No Companies Found
                            </h4>
                            <p class="text-muted">
                                Get started by adding your first company.
                            </p>

                            <a href="{{ route('super-admin.companies.create') }}" class="btn btn-success btn-lg">
                                <i class="mdi mdi-plus me-1"></i> Add Company
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

