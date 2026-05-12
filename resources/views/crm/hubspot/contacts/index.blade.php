@extends('layouts.master')

@section('title', 'CRM Contacts')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Contacts</h4>
            <p class="text-muted mb-0">Manage HubSpot-style contacts</p>
        </div>
        @can('create crm contacts')
            <a href="{{ route('crm.hubspot.contacts.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Add Contact
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.contacts.index') }}">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control"
                            placeholder="Search by name, email, job title">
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
                    <th>Email</th>
                    <th>Company</th>
                    <th>Owner</th>
                    <th>Updated</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contacts as $contact)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $contact->id }}</span></td>
                        <td>{{ trim(($contact->first_name ?? '') . ' ' . ($contact->last_name ?? '')) ?: '—' }}</td>
                        <td>{{ $contact->email ?? '—' }}</td>
                        <td>{{ $contact->crmCompany?->name ?? '—' }}</td>
                        <td>{{ $contact->owner?->name ?? '—' }}</td>
                        <td>{{ $contact->updated_at?->format('M d, Y') }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.contacts.show', $contact) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm contacts')
                                <a href="{{ route('crm.hubspot.contacts.edit', $contact) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm contacts')
                                <form action="{{ route('crm.hubspot.contacts.destroy', $contact) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this contact?');">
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
                        <td colspan="7" class="text-center py-4 text-muted">No contacts found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($contacts->hasPages())
        <div class="mt-3">
            {{ $contacts->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

