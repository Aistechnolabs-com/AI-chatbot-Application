@extends('layouts.master')

@section('title', 'Follow-up Time Details')

@section('content')

<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title mb-0">{{ $followUpTime->title }}</h4>
        <p class="text-muted mb-0 mt-2">
            <code>{{ $followUpTime->key }}</code> •
            Order: {{ $followUpTime->order }} •
            @if($followUpTime->is_active)
                <span class="badge bg-success">Active</span>
            @else
                <span class="badge bg-warning">Inactive</span>
            @endif
        </p>
    </div>
    <div class="col-md-6 text-md-end mb-3">
        <a href="{{ route('crm.follow-up-times.index') }}" class="btn-secondary btn">
            <i class="mdi mdi-arrow-left"></i> Back to Follow-up Times
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="card border">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0">
                                    <i class="mdi mdi-clock-outline me-2"></i>Duration Details
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">

                                        <tr>
                                            <td><strong>Hours:</strong></td>
                                            <td>{{ $followUpTime->hours }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Minutes:</strong></td>
                                            <td>{{ $followUpTime->minutes }}</td>
                                        </tr>
                                        <tr class="table-active">
                                            <td><strong>Total Duration:</strong></td>
                                            <td>{{ $followUpTime->formatted_duration }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Total Minutes:</strong></td>
                                            <td>{{ number_format($followUpTime->total_minutes) }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Short Format:</strong></td>
                                            <td><code>{{ $followUpTime->short_duration }}</code></td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card border">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0">
                                    <i class="mdi mdi-information-outline me-2"></i>Sequence Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <tr>
                                            <td><strong>Order:</strong></td>
                                            <td>
                                                <span class="badge bg-primary">{{ $followUpTime->order }}</span>
                                                <!-- @if($followUpTime->is_first)
                                                    <small class="text-success">(First)</small>
                                                @elseif($followUpTime->is_last)
                                                    <small class="text-warning">(Last)</small>
                                                @endif -->
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Status:</strong></td>
                                            <td>
                                                @if($followUpTime->is_active)
                                                    <span class="badge bg-success">Active</span>
                                                @else
                                                    <span class="badge bg-warning">Inactive</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Previous:</strong></td>
                                            <td>
                                                @if($followUpTime->getPreviousFollowUpTime())
                                                    <a href="{{ route('crm.follow-up-times.show', $followUpTime->getPreviousFollowUpTime()) }}">
                                                        {{ $followUpTime->getPreviousFollowUpTime()->title }}
                                                    </a>
                                                @else
                                                    <span class="text-muted">None</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Next:</strong></td>
                                            <td>
                                                @if($followUpTime->getNextFollowUpTime())
                                                    <a href="{{ route('crm.follow-up-times.show', $followUpTime->getNextFollowUpTime()) }}">
                                                        {{ $followUpTime->getNextFollowUpTime()->title }}
                                                    </a>
                                                @else
                                                    <span class="text-muted">None</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Follow-ups Count:</strong></td>
                                            <td>
                                                <span class="badge bg-info">{{ $followUpTime->followUps->count() }}</span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    
                </div>

                @if($followUpTime->description)
                <div class="row mt-3">
                    <div class="col-12">
                        <div class="card border">
                            <div class="card-header bg-light">
                                <h5 class="card-title mb-0">
                                    <i class="mdi mdi-text-box-outline me-2"></i>Description
                                </h5>
                            </div>
                            <div class="card-body">
                                <p class="mb-0">{{ $followUpTime->description }}</p>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <div class="d-flex gap-2 flex-wrap">
                    @can('edit follow-up-times')
                    <a href="{{ route('crm.follow-up-times.edit', $followUpTime) }}" class="btn btn-primary mt-3">
                        <i class="mdi mdi-pencil me-2"></i> Edit
                    </a>
                    @endcan
                    <a href="{{ route('crm.follow-up-times.index') }}" class="btn btn-secondary mt-3">
                        <i class="mdi mdi-arrow-left me-2"></i> Back to List
                    </a>
                    @can('delete follow-up-times')
                    @if($followUpTime->followUps->count() === 0)
                    <form action="{{ route('crm.follow-up-times.destroy', $followUpTime) }}"
                            method="POST" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger mt-3"
                                onclick="return confirm('Are you sure you want to delete this follow-up time?')">
                            <i class="mdi mdi-delete me-2"></i> Delete
                        </button>
                    </form>
                    @endif
                    @endcan
                </div>

                
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-body">
                <div class="card border mb-3">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            @can('edit follow-up-times')
                            <a href="{{ route('crm.follow-up-times.edit', $followUpTime) }}" class="btn btn-primary">
                                <i class="mdi mdi-pencil me-2"></i> Edit This Time
                            </a>
                            @endcan
                            @can('create follow-up-times')
                            <a href="{{ route('crm.follow-up-times.create') }}" class="btn btn-success">
                                <i class="mdi mdi-plus me-2"></i> Create New Time
                            </a>
                            @endcan
                            @can('view follow-ups')
                            <a href="{{ route('crm.follow-ups.index') }}" class="btn btn-info">
                                <i class="mdi mdi-message-reply-text me-2"></i> View Follow-ups
                            </a>
                            @endcan
                        </div>
                    </div>
                </div>

                @if($followUpTime->followUps->count() > 0)
                <div class="card border mb-3">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Recent Follow-ups</h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group list-group-flush">
                            @foreach($followUpTime->followUps()->latest()->limit(5)->get() as $followUp)
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="ms-2 me-auto">
                                        <div class="fw-bold">{{ $followUp->client->name ?? 'Unknown Client' }}</div>
                                        <small class="text-muted">{{ $followUp->created_at->format('M j, Y H:i') }}</small>
                                    </div>
                                    <span class="badge bg-{{ $followUp->status === 'completed' ? 'success' : ($followUp->status === 'pending' ? 'warning' : 'info') }}">
                                        {{ ucfirst($followUp->status) }}
                                    </span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @if($followUpTime->followUps->count() > 5)
                        <div class="text-center mt-2">
                            <a href="{{ route('crm.follow-ups.index', ['follow_up_time_key' => $followUpTime->key]) }}" class="btn btn-outline-primary">
                                View All {{ $followUpTime->followUps->count() }} Follow-ups
                            </a>
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                <div class="card border">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Metadata</h5>
                    </div>
                    <div class="card-body ">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td>{{ $followUpTime->created_at->format('M j, Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Updated:</strong></td>
                                    <td>{{ $followUpTime->updated_at->format('M j, Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <td><strong>ID:</strong></td>
                                    <td><code>{{ $followUpTime->id }}</code></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
