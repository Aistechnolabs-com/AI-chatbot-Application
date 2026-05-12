@extends('layouts.master')

@section('title', 'CRM Companies')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Companies</h4>
            <p class="text-muted mb-0">Manage external customer companies</p>
        </div>
        @can('create crm companies')
            <a href="{{ route('crm.hubspot.companies.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Add Company
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.companies.index') }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control"
                            placeholder="Search by name, domain, city">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-control">
                            <option value="">All Departments</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ ($departmentId == $department->id) ? 'selected' : '' }}>
                                    {{ $department->department_name }}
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
                    <th>Domain</th>
                    <th>City</th>
                    <th>Owner</th>
                    <th>Updated</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($companies as $crmCompany)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $crmCompany->id }}</span></td>
                        <td>{{ $crmCompany->name }}</td>
                        <td>{{ $crmCompany->domain ?? '—' }}</td>
                        <td>{{ $crmCompany->city ?? '—' }}</td>
                        <td>{{ $crmCompany->owner?->name ?? '—' }}</td>
                        <td>{{ $crmCompany->updated_at?->format('M d, Y') }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.companies.show', $crmCompany) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm companies')
                                <a href="{{ route('crm.hubspot.companies.edit', $crmCompany) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm companies')
                                <form action="{{ route('crm.hubspot.companies.destroy', $crmCompany) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this company?');">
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
                        <td colspan="7" class="text-center py-4 text-muted">No companies found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($companies->hasPages())
        <div class="mt-3">
            {{ $companies->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

