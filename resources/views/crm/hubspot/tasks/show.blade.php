@extends('layouts.master')

@section('title', 'Task Details')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="card-title mb-0">Task Details</h4>
                <a href="{{ route('crm.hubspot.tasks.index') }}" class="btn btn-light">Back</a>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <strong>Title:</strong>
                    <div>{{ $task->title }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Status:</strong>
                    <div>{{ $statusLabels[$task->status] ?? $task->status ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Priority:</strong>
                    <div>{{ $priorityLabels[$task->priority] ?? $task->priority ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Assigned To:</strong>
                    <div>{{ $task->assignedUser?->name ?? '—' }}</div>
                </div>
                <div class="col-md-6">
                    <strong>Due At:</strong>
                    <div>{{ $task->due_at?->format('M d, Y H:i') ?? '—' }}</div>
                </div>
                <div class="col-md-12">
                    <strong>Description:</strong>
                    <div>{{ $task->description ?? '—' }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

