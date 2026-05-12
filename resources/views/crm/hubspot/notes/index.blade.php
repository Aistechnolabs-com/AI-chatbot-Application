@extends('layouts.master')

@section('title', 'CRM Notes')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Notes</h4>
            <p class="text-muted mb-0">Manage notes by contact and department</p>
        </div>
        @can('create crm notes')
            <a href="{{ route('crm.hubspot.notes.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Add Note
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.notes.index') }}">
                <div class="row g-3">
                    <div class="col-md-10">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" value="{{ $search }}" class="form-control"
                            placeholder="Search by title or description">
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
                    <th>Title</th>
                    <th>Contact</th>
                    <th>Department</th>
                    <th>Updated</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($notes as $note)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $note->id }}</span></td>
                        <td>{{ $note->title }}</td>
                        <td>
                            @php
                                $contactName = trim(($note->contact?->first_name ?? '') . ' ' . ($note->contact?->last_name ?? ''));
                            @endphp
                            {{ $contactName ?: ($note->contact?->email ?? '—') }}
                        </td>
                        <td>{{ $note->department?->department_name ?? '—' }}</td>
                        <td>{{ $note->updated_at?->format('M d, Y H:i') ?? '—' }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.notes.show', $note) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm notes')
                                <a href="{{ route('crm.hubspot.notes.edit', $note) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm notes')
                                <form action="{{ route('crm.hubspot.notes.destroy', $note) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this note?');">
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
                        <td colspan="6" class="text-center py-4 text-muted">No notes found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($notes->hasPages())
        <div class="mt-3">
            {{ $notes->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

