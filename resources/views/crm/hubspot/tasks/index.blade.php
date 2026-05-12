@extends('layouts.master')

@section('title', 'CRM Tasks')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="card-title mb-1">CRM Tasks</h4>
            <p class="text-muted mb-0">Manage task assignments</p>
        </div>
        @can('create crm tasks')
            <a href="{{ route('crm.hubspot.tasks.create') }}" class="btn btn-primary">
                <i class="mdi mdi-plus me-2"></i> Add Task
            </a>
        @endcan
    </div>

    <div class="card border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('crm.hubspot.tasks.index') }}">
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
                    <th>Status</th>
                    <th>Priority</th>
                    <th>Assigned To</th>
                    <th>Due</th>
                    <th class="text-center" style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    <tr>
                        <td><span class="badge bg-secondary">{{ $task->id }}</span></td>
                        <td>{{ $task->title }}</td>
                        <td>{{ $statusLabels[$task->status] ?? $task->status ?? '—' }}</td>
                        <td>{{ $priorityLabels[$task->priority] ?? $task->priority ?? '—' }}</td>
                        <td>{{ $task->assignedUser?->name ?? '—' }}</td>
                        <td>{{ $task->due_at?->format('M d, Y H:i') ?? '—' }}</td>
                        <td class="text-center">
                            <a href="{{ route('crm.hubspot.tasks.show', $task) }}" class="btn btn-outline-info btn-sm">
                                <i class="mdi mdi-eye"></i>
                            </a>
                            @can('edit crm tasks')
                                <a href="{{ route('crm.hubspot.tasks.edit', $task) }}" class="btn btn-outline-primary btn-sm">
                                    <i class="mdi mdi-pencil"></i>
                                </a>
                            @endcan
                            @can('delete crm tasks')
                                <form action="{{ route('crm.hubspot.tasks.destroy', $task) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Delete this task?');">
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
                        <td colspan="7" class="text-center py-4 text-muted">No tasks found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($tasks->hasPages())
        <div class="mt-3">
            {{ $tasks->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection

