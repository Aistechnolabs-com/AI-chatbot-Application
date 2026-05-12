@extends('layouts.master')

@section('title', 'Companies')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="card-title mb-1">Companies Management</h4>
                            <p class="text-muted mb-0">Manage your client companies and their information</p>
                        </div>
                        <a href="{{ route('crm.companies.create') }}" class="btn btn-primary text-nowrap">
                            <i class="mdi mdi-plus me-2"></i> Add Company
                        </a>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-primary text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Companies</h6>
                                            <h3 class="mb-0 text-white">{{ $companies->total() }}</h3>
                                        </div>
                                        <i class="mdi mdi-domain fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-success text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Active Companies</h6>
                                            <h3 class="mb-0 text-white">{{ $companies->where('status', 'active')->count() }}</h3>
                                        </div>
                                        <i class="mdi mdi-check-circle fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-info text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Clients</h6>
                                            <h3 class="mb-0 text-white">{{ $companies->sum('client_count') }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-group fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
                            <div class="card bg-warning text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">This Month</h6>
                                            <h3 class="mb-0 text-white">
                                                {{ $companies->where('created_at', '>=', now()->startOfMonth())->count() }}
                                            </h3>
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
                            <form method="GET" action="{{ route('crm.companies.index') }}">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6 col-lg-3">
                                        <label for="search" class="form-label">Search Companies</label>
                                            <input type="text" id="search" name="search" class="form-control form-control-sm"
                                                placeholder="Search by name, industry..." value="{{ request('search') }}">
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                                        <label for="size" class="form-label">Company Size</label>
                                        <select name="size" id="size" class="form-select form-select-sm">
                                            <option value="">All Sizes</option>
                                            <option value="startup"
                                                {{ request('size') == 'startup' ? 'selected' : '' }}>Startup</option>
                                            <option value="small" {{ request('size') == 'small' ? 'selected' : '' }}>
                                                Small</option>
                                            <option value="medium" {{ request('size') == 'medium' ? 'selected' : '' }}>
                                                Medium</option>
                                            <option value="large" {{ request('size') == 'large' ? 'selected' : '' }}>
                                                Large</option>
                                            <option value="enterprise"
                                                {{ request('size') == 'enterprise' ? 'selected' : '' }}>Enterprise
                                            </option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                                        <label for="industry" class="form-label">Industry</label>
                                            <select name="industry" id="industry" class="form-select form-select-sm">
                                                <option value="">All Industries</option>
                                                <option value="technology"
                                                    {{ request('industry') == 'technology' ? 'selected' : '' }}>Technology
                                                </option>
                                                <option value="healthcare"
                                                    {{ request('industry') == 'healthcare' ? 'selected' : '' }}>Healthcare
                                                </option>
                                                <option value="finance"
                                                    {{ request('industry') == 'finance' ? 'selected' : '' }}>Finance
                                                </option>
                                                <option value="education"
                                                    {{ request('industry') == 'education' ? 'selected' : '' }}>Education
                                                </option>
                                                <option value="retail"
                                                    {{ request('industry') == 'retail' ? 'selected' : '' }}>Retail</option>
                                            </select>
                                    </div>
                                    <div class="col-12 col-md-12 col-lg-3">
                                        <label class="form-label d-none d-lg-block">&nbsp;</label>
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-magnify me-1"></i> Search
                                            </button>
                                            <a href="{{ route('crm.companies.index') }}"
                                                class="btn btn-outline-secondary btn-sm">
                                                <i class="mdi mdi-refresh me-1"></i> Clear
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Companies Table -->
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 60px;">#</th>
                                    <th>Company Name</th>
                                    <th>Website</th>
                                    <th>Size</th>
                                    <th>Industry</th>
                                    <th>Clients</th>
                                    <th>Created</th>
                                    <th class="text-center" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($companies as $company)
                                    <tr>
                                        <td class="text-center">
                                            <span class="badge bg-secondary">{{ $company->id }}</span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <i class="mdi mdi-domain me-2 text-primary"></i>
                                                <div>
                                                    <h6 class="mb-0">
                                                        <a href="{{ route('crm.companies.show', $company) }}"
                                                            class="text-decoration-none">
                                                            {{ $company->name }}
                                                        </a>
                                                    </h6>
                                                    <small class="text-muted">{{ $company->email ?? 'No email' }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($company->website)
                                                <a href="{{ $company->website }}" target="_blank"
                                                    class="text-decoration-none">
                                                    <i class="mdi mdi-web me-1"></i>{{ $company->website }}
                                                </a>
                                            @else
                                                <span class="text-muted">
                                                    <i class="mdi mdi-web-off me-1"></i>No website
                                                </span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($company->size)
                                                <span class="badge bg-info">{{ ucfirst($company->size) }}</span>
                                            @else
                                                <span class="badge bg-secondary">Not specified</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($company->industry)
                                                <span class="badge bg-secondary">{{ ucfirst($company->industry) }}</span>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <span class="badge bg-primary me-2">{{ $company->client_count }}</span>
                                                @if ($company->client_count > 0)
                                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                                        data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="View clients">
                                                        <i class="mdi mdi-account-multiple"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <i class="mdi mdi-calendar me-1"></i>
                                                {{ $company->created_at->format('M d, Y') }}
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
                                                        <a class="dropdown-item" href="{{ route('crm.companies.show', $company) }}">
                                                            <i class="mdi mdi-eye me-2"></i>View
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('crm.companies.edit', $company) }}">
                                                            <i class="mdi mdi-pencil me-2"></i>Edit
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form action="{{ route('crm.companies.destroy', $company) }}" method="POST"
                                                            class="d-inline w-100"
                                                            onsubmit="return confirm('Are you sure you want to delete this company? This action cannot be undone.')">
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
                                        <td colspan="8" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="mdi mdi-domain-off fs-1 mb-3"></i>
                                                <h6>No companies found</h6>
                                                <p class="mb-0">Create your first company to get started.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    @if ($companies->hasPages())
                        <div>
                            {{ $companies->links('pagination::bootstrap-5') }}
                        </div>
                    @endif

                    <!-- Quick Actions -->
                    <div class="mt-4">
                        <div class="card border-0">
                            <div class="card-body">
                                <div class="row align-items-center g-3">
                                    <div class="col-md-7 col-lg-8">
                                        <h6 class="mb-2">
                                            <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                            Quick Actions
                                        </h6>
                                        <p class="text-muted mb-0">
                                            Manage your companies and related CRM data efficiently.
                                        </p>
                                    </div>
                                    <div class="col-md-5 col-lg-4 text-md-end">
                                        <a href="{{ route('crm.clients.index') }}"
                                            class="btn btn-outline-primary btn-sm me-2 mb-3">
                                            <i class="mdi mdi-account-group me-2"></i>Manage Clients
                                        </a>
                                        <a href="{{ route('crm.leads.index') }}" class="btn btn-outline-info btn-sm me-2 mb-3">
                                            <i class="mdi mdi-target me-2"></i>Manage Leads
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
