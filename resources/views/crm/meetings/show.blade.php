@extends('layouts.master')

@section('title', $meeting->title)

@section('content')
<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title mb-1">{{ $meeting->title }}</h4>
    </div>
    <div class="col-md-6 mb-3">
    <div class="d-flex gap-2 justify-content-md-end flex-wrap">
        @can('edit meetings')
        <a href="{{ route('crm.meetings.edit', $meeting) }}" class="btn-warning btn ">
            <i class="mdi mdi-pencil"></i> Edit
        </a>
        @endcan
        <a href="{{ route('crm.meetings.index') }}" class="btn-secondary btn ">
            <i class="mdi mdi-arrow-left"></i> Back to Meetings
        </a>
    </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <h5>Meeting Information</h5>
                        <div class="table-responsive">
                            <table class="table table-borderless">
                                <tr>
                                    <td width="180"><strong>Title:</strong></td>
                                    <td>{{ $meeting->title }}</td>
                                </tr>

                                @if($meeting->location && filter_var($meeting->location, FILTER_VALIDATE_URL) && (str_contains($meeting->location, 'meet.google.com') || str_contains($meeting->location, 'zoom.us')))
                                <tr>
                                    <td><strong>Meeting Link:</strong></td>
                                    <td>
                                        <a href="{{ $meeting->location }}" target="_blank"
                                            class="btn btn-sm btn-primary">
                                            <i class="mdi mdi-video"></i> Join Meeting
                                        </a>
                                        <br>
                                        <small class="text-muted">{{ $meeting->location }}</small>
                                    </td>
                                </tr>
                                @endif

                                <tr>
                                    <td><strong>Status:</strong></td>
                                    <td>
                                        <span
                                            class="badge badge-{{ $meeting->status == 'completed' ? 'success' : ($meeting->status == 'cancelled' ? 'danger' : ($meeting->status == 'rescheduled' ? 'warning' : 'info')) }}">
                                            {{ ucfirst($meeting->status) }}
                                        </span>
                                    </td>
                                </tr>

                                @if($meeting->type)
                                <tr>
                                    <td><strong>Type:</strong></td>
                                    <td>
                                        <span class="badge badge-info">
                                            {{ ucfirst(str_replace('_', ' ', $meeting->type)) }}
                                        </span>
                                    </td>
                                </tr>
                                @endif


                                <tr>
                                    <td><strong>Start Time:</strong></td>
                                    <td>
                                        <i class="mdi mdi-calendar-clock"></i>
                                        {{ $meeting->start_time ? $meeting->start_time->format('F d, Y \a\t g:i A') : 'Not set' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>End Time:</strong></td>
                                    <td>{{ $meeting->formatted_end_time }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Duration:</strong></td>
                                    <td>
                                        <i class="mdi mdi-timer"></i>
                                        {{ $meeting->duration }} minutes
                                    </td>
                                </tr>
                                {{-- @if($meeting->meeting_date)
                                <tr>
                                    <td><strong>Meeting Date:</strong></td>
                                    <td>{{ $meeting->formatted_meeting_date }}</td>
                                </tr>
                                @endif --}}

                                @if($meeting->location)
                                <tr>
                                    <td><strong>Location:</strong></td>
                                    <td>
                                        <i class="mdi mdi-map-marker"></i>
                                        @if(filter_var($meeting->location, FILTER_VALIDATE_URL))
                                        <a href="{{ $meeting->location }}" target="_blank">{{ $meeting->location }}</a>
                                        @else
                                        {{ $meeting->location }}
                                        @endif
                                    </td>
                                </tr>
                                @endif


                                <tr>
                                    <td><strong>Created:</strong></td>
                                    <td>
                                        <i class="mdi mdi-clock-outline"></i>
                                        {{  $meeting->convertToIst($meeting->created_at->toDateTimeString()) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td><strong>Last Updated:</strong></td>
                                    <td>
                                        <i class="mdi mdi-update"></i>
                                        {{ $meeting->convertToIst($meeting->updated_at->toDateTimeString()) }}
                                    </td>
                                </tr>
                            </table>
                        </div>

                        @if($meeting->description)
                        <h5 class="mt-4">Description</h5>
                        <div class="card bg-light">
                            <div class="card-body">
                                {{ $meeting->description }}
                            </div>
                        </div>
                        @endif

                        @if($meeting->agenda)
                        <h5 class="mt-4">Agenda</h5>
                        <div class="card bg-light">
                            <div class="card-body">
                                {!! nl2br(e($meeting->agenda)) !!}
                            </div>
                        </div>
                        @endif

                        @if($meeting->minutes_of_meeting)
                        <h5 class="mt-4">Minutes of Meeting</h5>
                        <div class="card bg-light">
                            <div class="card-body">
                                {!! nl2br(e($meeting->minutes_of_meeting)) !!}
                            </div>
                        </div>
                        @endif
                    </div>

                    <div class="col-md-4">
                        <!-- Quick Actions -->
                        @if($meeting->location && filter_var($meeting->location, FILTER_VALIDATE_URL))
                        <div class="card bg-primary text-white mb-3">
                            <div class="card-body text-center">
                                <h5 class="card-title">
                                    <i class="mdi mdi-video"></i> Join Meeting
                                </h5>
                                <a href="{{ $meeting->location }}" target="_blank" class="btn btn-light btn-lg">
                                    <i class="mdi mdi-link-variant"></i> Open Meeting Link
                                </a>
                                <br>
                                <button class="btn btn-sm btn-outline-light mt-2"
                                    onclick="copyToClipboard('{{ $meeting->location }}')">
                                    <i class="mdi mdi-content-copy"></i> Copy Link
                                </button>
                            </div>
                        </div>
                        @endif

                        <!-- Related Information -->
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="mdi mdi-account-group"></i> Related Information
                                </h6>

                                @if($meeting->client)
                                <div class="mb-3">
                                    <strong><i class="mdi mdi-account"></i> Client:</strong><br>
                                    <a href="{{ route('crm.clients.show', $meeting->client) }}"
                                        class="btn btn-sm btn-info">
                                        {{ $meeting->client->full_name }}
                                    </a>
                                    @if($meeting->client->email)
                                    <br><small class="text-muted">
                                        <i class="mdi mdi-email"></i> {{ $meeting->client->email }}
                                    </small>
                                    @endif
                                    @if($meeting->client->phone)
                                    <br><small class="text-muted">
                                        <i class="mdi mdi-phone"></i> {{ $meeting->client->formatted_phone ?? $meeting->client->phone }}
                                    </small>
                                    @endif
                                </div>
                                @endif

                                @if($meeting->user)
                                <div class="mb-3">
                                    <strong>Primary Assigned:</strong><br>
                                    {{ $meeting->user->name }}<br>
                                    <small class="text-muted">{{ $meeting->user->email }}</small>
                                </div>
                                @endif

                                @if($meeting->users && $meeting->users->count() > 0)
                                <div class="mb-3">
                                    <strong>All Assignees:</strong><br>
                                    <div class="mt-2">
                                        @foreach($meeting->users as $assignedUser)
                                        <div class="d-flex align-items-center mb-2">
                                            <span
                                                class="badge {{ $assignedUser->pivot->role === 'organizer' ? 'bg-primary' : 'bg-secondary' }} me-2">
                                                {{ ucfirst($assignedUser->pivot->role) }}
                                            </span>
                                            <div>
                                                <div>{{ $assignedUser->name }}</div>
                                                <small class="text-muted">{{ $assignedUser->email }}</small>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                @if($meeting->attachment_count ?? 0 > 0)
                                <div class="mb-3">
                                    <strong><i class="mdi mdi-paperclip"></i> Attachments:</strong><br>
                                    <span class="badge badge-info">{{ $meeting->attachment_count }} files</span>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Meeting Statistics -->
                        <div class="card bg-light mt-3">
                            <div class="card-body">
                                <h6 class="card-title">
                                    <i class="mdi mdi-chart-box"></i> Meeting Stats
                                </h6>

                                <div class="mb-2">
                                    <small class="text-muted">Status:</small><br>
                                    <span
                                        class="badge badge-{{ $meeting->status == 'completed' ? 'success' : ($meeting->status == 'cancelled' ? 'danger' : 'info') }}">
                                        {{ ucfirst($meeting->status) }}
                                    </span>
                                </div>

                                @if($meeting->start_time)
                                <div class="mb-2">
                                    <small class="text-muted">Time until meeting:</small><br>
                                    @if($meeting->start_time->isFuture())
                                    <span class="text-primary">
                                        <i class="mdi mdi-clock-outline"></i>
                                        {{ $meeting->start_time->diffForHumans() }}
                                    </span>
                                    @else
                                    <span class="text-muted">
                                        <i class="mdi mdi-clock-outline"></i>
                                        {{ $meeting->start_time->diffForHumans() }}
                                    </span>
                                    @endif
                                </div>
                                @endif

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
function copyToClipboard(text) {
    // Create temporary textarea element
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);

    // Select and copy
    textarea.select();
    document.execCommand('copy');

    // Remove textarea
    document.body.removeChild(textarea);

    // Show success message
    alert('Meeting link copied to clipboard!');
}
</script>
@endpush
