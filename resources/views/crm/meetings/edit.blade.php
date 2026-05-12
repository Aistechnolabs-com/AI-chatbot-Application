@extends('layouts.master')

@section('title', 'Edit Meeting')

@section('content')


<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title mb-1">{{ $meeting->title }}</h4>
    </div>
    <div class="col-md-6 text-md-end ">
        <a href="{{ route('crm.meetings.show', $meeting) }}" class="btn-info btn mb-3">
            <i class="mdi mdi-eye"></i> View
        </a>
        <a href="{{ route('crm.meetings.index') }}" class="btn-secondary btn mb-3">
            <i class="mdi mdi-arrow-left"></i> Back to Meetings
        </a>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('crm.meetings.update', $meeting) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <!-- Read-Only Section -->
                    <div class="alert alert-info">
                        <i class="mdi mdi-information"></i> <strong>Note:</strong>
                        @if(in_array($meeting->type, ['calendly', 'calendly_alliance', 'calendly_ais']))
                            Only Status, Assigned To, and Minutes of Meeting can be edited. Start/End times are managed by Calendly. Other fields are read-only.
                        @else
                            Only Status, Assigned To, Start/End Date & Time, and Minutes of Meeting can be edited. Other fields are read-only.
                        @endif
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label" for="title">Meeting Title</label>
                                <input type="text" class="form-control" id="title" value="{{ $meeting->title }}"
                                    readonly style="background-color: #f8f9fa; cursor: not-allowed;">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label" for="type">Meeting Type</label>
                                <input type="text" class="form-control" id="type"
                                    value="{{ ucfirst(str_replace('_', ' ', $meeting->type)) }}" readonly
                                    style="background-color: #f8f9fa; cursor: not-allowed;">
                            </div>
                        </div>
                    </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="client_name">Client</label>
                                <input type="text" class="form-control" id="client_name"
                                    value="{{ $meeting->client ? $meeting->client->full_name : 'N/A' }}" readonly
                                    style="background-color: #f8f9fa; cursor: not-allowed;">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="department_name">Department</label>
                                <input type="text" class="form-control" id="department_name"
                                    value="{{ $meeting->department ? $meeting->department->department_name : 'N/A' }}" readonly
                                    style="background-color: #f8f9fa; cursor: not-allowed;">
                            </div>
                        </div>
                    </div>


                    <div class="row">
                        <div class="col-md-12">
                            <div class="mb-3">
                                <label class="form-label" for="location_display">Location / Meeting Link</label>
                                <input type="text" class="form-control" id="location_display"
                                    value="{{ $meeting->location ?: 'N/A' }}" readonly
                                    style="background-color: #f8f9fa; cursor: not-allowed;">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description_display">Description</label>
                        <textarea class="form-control" id="description_display" rows="3" readonly
                            style="background-color: #f8f9fa; cursor: not-allowed;">{{ $meeting->description ?: 'N/A' }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="agenda_display">Agenda</label>
                        <textarea class="form-control" id="agenda_display" rows="4" readonly
                            style="background-color: #f8f9fa; cursor: not-allowed;">{{ $meeting->agenda ?: 'N/A' }}</textarea>
                    </div>

                    <hr class="my-4">

                    <!-- Editable Section -->
                    <div class="alert alert-success">
                        <i class="mdi mdi-pencil"></i> <strong>Editable Fields</strong>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="status">Status *</label>
                                <select class="form-select @error('status') is-invalid @enderror" id="status"
                                    name="status" required>
                                    @foreach($statuses as $status)
                                    <option value="{{ $status }}"
                                        {{ old('status', $meeting->status) == $status ? 'selected' : '' }}>
                                        {{ ucfirst($status) }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="department_id" class="form-label">Update Department</label>
                                <select class="form-select @error('department_id') is-invalid @enderror" id="department_id" name="department_id">
                                    <option value="">Select Department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ old('department_id', $meeting->department_id) == $department->id ? 'selected' : '' }}>
                                            {{ $department->department_name }} ({{ $department->company->company_name }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Assigned To (Multiple Selection) <span class="text-danger">*</span></label>
                                <div class="user-selection-container @error('user_ids') is-invalid @enderror" id="userSelectionContainer">
                                    <div class="search-box mb-2">
                                        <input type="text" class="form-control form-control-sm" id="userSearch"
                                            placeholder="🔍 Search users...">
                                    </div>
                                    <div class="user-list-wrapper">
                                        <div class="user-list" id="userList">
                                            @foreach($users as $index => $user)
                                            <div class="user-item" data-user-name="{{ strtolower($user->name) }}"
                                                data-user-email="{{ strtolower($user->email) }}">
                                                <label class="user-checkbox-label">
                                                    <input type="checkbox" name="user_ids[]" value="{{ $user->id }}"
                                                        class="user-checkbox"
                                                        {{ in_array($user->id, old('user_ids', $meeting->users->pluck('id')->toArray())) ? 'checked' : '' }}>
                                                    <span class="user-info">
                                                        <span class="user-avatar">
                                                            <i class="mdi mdi-account-circle"></i>
                                                        </span>
                                                        <span class="user-details">
                                                            <span class="user-name">{{ $user->name }}</span>
                                                            <span class="user-email">{{ $user->email }}</span>
                                                        </span>
                                                    </span>
                                                    <span class="checkmark">
                                                        <i class="mdi mdi-check"></i>
                                                    </span>
                                                </label>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="selected-count" id="selectedCount">
                                        <i class="mdi mdi-account-multiple"></i> <span id="countText">0 users
                                            selected</span>
                                    </div>
                                </div>
                                @error('user_ids')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                                {{-- <div class="invalid-feedback d-block" id="userValidationError" style="display: none;">
                                    Please select at least one user to assign the meeting to.
                                </div> --}}
                                <small class="text-muted">
                                    <i class="mdi mdi-information"></i> First selected user will be the organizer.
                                </small>
                            </div>
                        </div>
                    </div>

                    @if(in_array($meeting->type, ['calendly', 'calendly_alliance', 'calendly_ais']))
                    @php
                        $calendlyEvent = $meeting->calendlyEvents()->latest()->first();
                        $rescheduleUrl = null;

                        if ($calendlyEvent && $calendlyEvent->raw_payload) {
                            $payload = is_string($calendlyEvent->raw_payload) ?
                                json_decode($calendlyEvent->raw_payload, true) :
                                $calendlyEvent->raw_payload;
                            $rescheduleUrl = $payload['payload']['reschedule_url'] ?? null;
                        }
                    @endphp

                    <!-- Calendly Meeting Info -->
                    <div class="alert alert-warning">
                        <i class="mdi mdi-calendar-clock"></i>
                        <strong>Calendly Meeting:</strong> This meeting was scheduled via Calendly. Use the iframe below to reschedule, or only update Status, Assigned Users, and Minutes of Meeting.
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Current Start Time</label>
                                <input type="text" class="form-control" readonly
                                    value="{{ $meeting->start_time?->format('M d, Y g:i A') }}"
                                    style="background-color: #f8f9fa; cursor: not-allowed;">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Current End Time</label>
                                <input type="text" class="form-control" readonly
                                    value="{{ $meeting->end_time?->format('M d, Y g:i A') }}"
                                    style="background-color: #f8f9fa; cursor: not-allowed;">
                            </div>
                        </div>
                    </div>

                    @if($rescheduleUrl)
                    <!-- Calendly Reschedule Iframe -->
                    <div id="calendlyRescheduleContainer" class="mb-4">
                        <div class="card border-primary">
                            <div class="card-header bg-gradient-calendly text-white">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <i class="mdi mdi-calendar-edit"></i> Reschedule Meeting via Calendly
                                    </h5>
                                    <button type="button" class="btn btn-sm btn-light" id="toggleCalendlyIframe">
                                        <i class="mdi mdi-chevron-up" id="toggleIcon"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body p-0" id="calendlyIframeBody">
                                <div class="calendly-inline-widget"
                                     data-url="{{ $rescheduleUrl }}"
                                     style="min-width:320px;height:700px;">
                                </div>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3">
                            <i class="mdi mdi-information"></i> After rescheduling in Calendly, the meeting time will be automatically updated. You can also
                            <a href="{{ $rescheduleUrl }}" target="_blank" class="alert-link">open in new tab <i class="mdi mdi-open-in-new"></i></a>
                        </div>
                    </div>
                    @else
                    <div class="alert alert-warning">
                        <h5 class="alert-heading"><i class="mdi mdi-alert-circle"></i> Reschedule Link Unavailable</h5>
                        <p class="mb-2">The reschedule link for this meeting is no longer available. This can happen if:</p>
                        <ul class="mb-3">
                            <li>The meeting was recently rescheduled</li>
                            <li>The Calendly event has been cancelled</li>
                            <li>The booking link has expired</li>
                        </ul>
                        <p class="mb-0">
                            <strong>What to do:</strong> Please
                            <a href="{{ route('crm.meetings.create') }}" class="alert-link">create a new Calendly meeting</a>
                            or contact the attendee directly.
                        </p>
                    </div>
                    @endif
                    @else
                    <!-- Regular Meeting Time Fields -->
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="start_time">Start Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control @error('start_time') is-invalid @enderror"
                                    id="start_time" name="start_time"
                                    value="{{ old('start_time', $meeting->start_time?->format('Y-m-d\TH:i')) }}"
                                    required>
                                @error('start_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="end_time">End Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control @error('end_time') is-invalid @enderror"
                                    id="end_time" name="end_time"
                                    value="{{ old('end_time', $meeting->end_time?->format('Y-m-d\TH:i')) }}"
                                    required>
                                @error('end_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Minutes of Meeting - Highlighted Section -->
                    <div class="mom-section">
                        <div class="mom-header">
                            <div class="mom-icon">
                                <i class="mdi mdi-file-document-edit"></i>
                            </div>
                            <div class="mom-title-wrapper">
                                <h5 class="mom-title">Minutes of Meeting (MOM)</h5>
                                <p class="mom-subtitle">Document important discussion points, decisions, and action
                                    items</p>
                            </div>
                            @if(empty($meeting->minutes_of_meeting))
                            <div class="mom-badge badge-pending">
                                <i class="mdi mdi-alert-circle"></i> Pending
                            </div>
                            @else
                            <div class="mom-badge badge-completed">
                                <i class="mdi mdi-check-circle"></i> Completed
                            </div>
                            @endif
                        </div>

                        <div class="mom-body">
                            <textarea
                                class="form-control mom-textarea @error('minutes_of_meeting') is-invalid @enderror"
                                id="minutes_of_meeting" name="minutes_of_meeting" rows="8"
                                placeholder="📝 Enter meeting minutes here...

                                            ✓ Key Discussion Points
                                            ✓ Decisions Made
                                            ✓ Action Items & Responsibilities
                                            ✓ Next Steps
                                            ✓ Follow-up Required">{{ old('minutes_of_meeting', $meeting->minutes_of_meeting) }}</textarea>
                            @error('minutes_of_meeting')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mom-footer">
                            <div class="mom-tips">
                                <i class="mdi mdi-lightbulb-on"></i>
                                <strong>Pro Tips:</strong> Include attendee names, specific decisions, deadlines, and
                                who is responsible for each action item.
                            </div>
                        </div>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-primary mb-3">
                            <i class="mdi mdi-content-save"></i> Update Meeting
                        </button>
                        <a href="{{ route('crm.meetings.show', $meeting) }}" class="btn btn-secondary mb-3">
                            <i class="mdi mdi-close"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    /* Calendly Reschedule Container */
    #calendlyRescheduleContainer {
        animation: fadeIn 0.3s ease-in-out;
    }

    #calendlyRescheduleContainer .card {
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .bg-gradient-calendly {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    #calendlyRescheduleContainer .card-header {
        cursor: pointer;
    }

    /* Calendly iframe container */
    .calendly-inline-widget {
        border-radius: 0 0 8px 8px;
        overflow: hidden;
    }

    /* Toggle button in header */
    #toggleCalendlyIframe {
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        color: white;
        transition: all 0.3s ease;
    }

    #toggleCalendlyIframe:hover {
        background: rgba(255, 255, 255, 0.3);
        border-color: rgba(255, 255, 255, 0.5);
    }

    #toggleCalendlyIframe i {
        transition: transform 0.3s ease;
    }

    #toggleCalendlyIframe.collapsed i {
        transform: rotate(180deg);
    }

    /* Collapse animation */
    #calendlyIframeBody {
        transition: all 0.3s ease;
        overflow: hidden;
    }

    #calendlyIframeBody.collapsed {
        max-height: 0 !important;
        padding: 0 !important;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Minutes of Meeting Section */
    .mom-section {
        border: 3px solid #ffd700;
        border-radius: 12px;
        background: linear-gradient(135deg, #fff9e6 0%, #fffbf0 100%);
        box-shadow: 0 8px 24px rgba(255, 215, 0, 0.2);
        margin-bottom: 25px;
        overflow: hidden;
        animation: pulseGlow 2s ease-in-out infinite;
        position: relative;
    }

    @keyframes pulseGlow {

        0%,
        100% {
            box-shadow: 0 8px 24px rgba(255, 215, 0, 0.2);
        }

        50% {
            box-shadow: 0 8px 32px rgba(255, 215, 0, 0.4);
        }
    }

    .mom-section::before {
        content: '⭐ IMPORTANT';
        position: absolute;
        top: 10px;
        right: 10px;
        background: linear-gradient(135deg, #ff6b6b 0%, #ff8e53 100%);
        color: white;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: bold;
        letter-spacing: 0.5px;
        z-index: 1;
        animation: bounce 2s ease-in-out infinite;
    }

    @keyframes bounce {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-5px);
        }
    }

    /* MOM Header */
    .mom-header {
        display: flex;
        align-items: center;
        padding: 20px 25px;
        background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
        border-bottom: 2px solid #f0c000;
        gap: 15px;
        position: relative;
    }

    .mom-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: white;
        color: #ffd700;
        font-size: 32px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        flex-shrink: 0;
    }

    .mom-title-wrapper {
        flex: 1;
    }

    .mom-title {
        margin: 0;
        font-size: 22px;
        font-weight: 700;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .mom-subtitle {
        margin: 4px 0 0 0;
        font-size: 14px;
        color: #5a6c7d;
        font-weight: 500;
    }

    .mom-badge {
        padding: 8px 16px;
        border-radius: 25px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
        white-space: nowrap;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    .badge-pending {
        background: linear-gradient(135deg, #ff6b6b 0%, #ff8e53 100%);
        color: white;
        animation: pulse 1.5s ease-in-out infinite;
    }

    @keyframes pulse {

        0%,
        100% {
            transform: scale(1);
        }

        50% {
            transform: scale(1.05);
        }
    }

    .badge-completed {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white;
    }

    /* MOM Body */
    .mom-body {
        padding: 25px;
        background: white;
    }

    .mom-textarea {
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        padding: 15px;
        font-size: 15px;
        line-height: 1.8;
        transition: all 0.3s ease;
        resize: vertical;
        min-height: 200px;
    }

    .mom-textarea:focus {
        border-color: #ffd700;
        box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
        background: #fffef8;
    }

    .mom-textarea::placeholder {
        color: #95a5a6;
        font-style: italic;
    }

    /* MOM Footer */
    .mom-footer {
        padding: 15px 25px;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-top: 2px solid #e0e0e0;
    }

    .mom-tips {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        color: #5a6c7d;
        font-size: 13px;
        line-height: 1.6;
    }

    .mom-tips i {
        font-size: 20px;
        color: #ffd700;
        flex-shrink: 0;
        margin-top: 2px;
    }

    .mom-tips strong {
        color: #2c3e50;
    }

    /* Responsive Design for MOM */
    @media (max-width: 768px) {
        .mom-section::before {
            font-size: 10px;
            padding: 3px 10px;
            top: 8px;
            right: 8px;
        }

        .mom-header {
            padding: 15px 20px;
            flex-wrap: wrap;
        }

        .mom-icon {
            width: 50px;
            height: 50px;
            font-size: 26px;
        }

        .mom-title {
            font-size: 18px;
        }

        .mom-subtitle {
            font-size: 12px;
        }

        .mom-badge {
            padding: 6px 12px;
            font-size: 11px;
        }

        .mom-body {
            padding: 20px;
        }

        .mom-textarea {
            font-size: 14px;
            padding: 12px;
        }

        .mom-footer {
            padding: 12px 20px;
        }

        .mom-tips {
            font-size: 12px;
        }
    }

    @media (max-width: 576px) {
        .mom-header {
            padding: 12px 15px;
        }

        .mom-icon {
            width: 45px;
            height: 45px;
            font-size: 22px;
        }

        .mom-title {
            font-size: 16px;
        }

        .mom-subtitle {
            display: none;
        }

        .mom-body {
            padding: 15px;
        }

        .mom-footer {
            padding: 10px 15px;
        }
    }

    /* User Selection Container */
    .user-selection-container {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        background: #ffffff;
        overflow: hidden;
    }

    .user-selection-container.is-invalid {
        border-color: #dc3545;
    }

    /* Search Box */
    .search-box {
        padding: 10px;
        background: #f8f9fa;
        border-bottom: 1px solid #e0e0e0;
    }

    .search-box input {
        border-radius: 6px;
        border: 1px solid #ced4da;
        padding: 8px 12px;
    }

    .search-box input:focus {
        border-color: #7366ff;
        box-shadow: 0 0 0 0.2rem rgba(115, 102, 255, 0.15);
    }

    /* User List Wrapper */
    .user-list-wrapper {
        max-height: 280px;
        overflow-y: auto;
        overflow-x: hidden;
    }

    /* Custom Scrollbar */
    .user-list-wrapper::-webkit-scrollbar {
        width: 8px;
    }

    .user-list-wrapper::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    .user-list-wrapper::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 4px;
    }

    .user-list-wrapper::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }

    /* User List */
    .user-list {
        padding: 0;
        margin: 0;
    }

    /* User Item */
    .user-item {
        border-bottom: 1px solid #f0f0f0;
        transition: background-color 0.2s ease;
    }

    .user-item:last-child {
        border-bottom: none;
    }

    .user-item:hover {
        background-color: #f8f9fa;
    }

    /* User Checkbox Label */
    .user-checkbox-label {
        display: flex;
        align-items: center;
        padding: 12px 15px;
        margin: 0;
        cursor: pointer;
        position: relative;
        transition: all 0.2s ease;
    }

    .user-checkbox-label:hover {
        background-color: #f0f4ff;
    }

    /* Hide default checkbox */
    .user-checkbox {
        position: absolute;
        opacity: 0;
        cursor: pointer;
    }

    /* User Info */
    .user-info {
        display: flex;
        align-items: center;
        flex: 1;
        gap: 12px;
    }

    /* User Avatar */
    .user-avatar {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        font-size: 24px;
        flex-shrink: 0;
    }

    /* User Details */
    .user-details {
        display: flex;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
    }

    .user-name {
        font-weight: 500;
        color: #2c3e50;
        font-size: 14px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .user-email {
        font-size: 12px;
        color: #7f8c8d;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Checkmark */
    .checkmark {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border: 2px solid #ddd;
        border-radius: 6px;
        background: white;
        transition: all 0.2s ease;
        flex-shrink: 0;
    }

    .checkmark i {
        font-size: 16px;
        color: white;
        opacity: 0;
        transition: opacity 0.2s ease;
    }

    /* Checked State */
    .user-checkbox:checked~.user-info~.checkmark {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-color: #667eea;
    }

    .user-checkbox:checked~.user-info~.checkmark i {
        opacity: 1;
    }

    .user-checkbox:checked~.user-info .user-avatar {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
    }

    /* Selected Count */
    .selected-count {
        padding: 10px 15px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        font-weight: 500;
        font-size: 13px;
        text-align: center;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .selected-count i {
        font-size: 16px;
    }

    /* No Results Message */
    .no-results {
        padding: 20px;
        text-align: center;
        color: #7f8c8d;
        font-size: 14px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .user-list-wrapper {
            max-height: 220px;
        }

        .user-checkbox-label {
            padding: 10px 12px;
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            font-size: 20px;
        }

        .user-name {
            font-size: 13px;
        }

        .user-email {
            font-size: 11px;
        }
    }

    @media (max-width: 576px) {
        .user-info {
            gap: 10px;
        }

        .user-email {
            display: none;
        }
    }
</style>
@endpush

@push('scripts')
<!-- Calendly Widget Script -->
@if(in_array($meeting->type, ['calendly', 'calendly_alliance', 'calendly_ais']))
<script type="text/javascript" src="https://assets.calendly.com/assets/external/widget.js"></script>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
 // Check if this is a Calendly meeting (any variant)
 const isCalendlyMeeting = {{ in_array($meeting->type, ['calendly', 'calendly_alliance', 'calendly_ais']) ? 'true' : 'false' }};

    // ========================================
    // Calendly Reschedule Integration
    // ========================================
    if (isCalendlyMeeting) {
        const toggleBtn = document.getElementById('toggleCalendlyIframe');
        const iframeBody = document.getElementById('calendlyIframeBody');
        const toggleIcon = document.getElementById('toggleIcon');

        if (toggleBtn && iframeBody) {
            // Toggle iframe visibility
            toggleBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                iframeBody.classList.toggle('collapsed');
                toggleBtn.classList.toggle('collapsed');
            });

            // Also toggle when clicking header
            const cardHeader = document.querySelector('#calendlyRescheduleContainer .card-header');
            if (cardHeader) {
                cardHeader.addEventListener('click', function(e) {
                    if (e.target !== toggleBtn && !toggleBtn.contains(e.target)) {
                        iframeBody.classList.toggle('collapsed');
                        toggleBtn.classList.toggle('collapsed');
                    }
                });
            }
        }

        // Listen for Calendly reschedule event
        window.addEventListener('message', function(e) {
            if (e.origin === "https://calendly.com") {
                console.log('Calendly event received:', e.data);

                // Handle reschedule event
                if (e.data.event && e.data.event === 'calendly.event_scheduled') {
                    console.log('Meeting rescheduled:', e.data);

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Meeting Rescheduled!',
                            text: 'Your meeting has been successfully rescheduled. The page will reload to show the updated time.',
                            timer: 3000,
                            showConfirmButton: false
                        }).then(() => {
                            // Reload the page to show updated meeting time
                            window.location.reload();
                        });
                    } else {
                        alert('Meeting rescheduled successfully!');
                        window.location.reload();
                    }
                }

                // Handle cancel event (if user cancels during reschedule)
                if (e.data.event && e.data.event === 'calendly.event_type_viewed') {
                    console.log('Calendly reschedule page viewed');
                }
            }
        });
    }

    // ========================================
    // Automatic End Time Adjustment (Add 1 hour to start time)
    // ========================================
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');

    if (startTimeInput && endTimeInput) {
        startTimeInput.addEventListener('change', function() {
            if (this.value) {
                // Create a Date object from the start time
                const startDate = new Date(this.value);

                // Add 60 minutes (1 hour) to the start time
                const endDate = new Date(startDate.getTime() + 60 * 60 * 1000);

                // Format the date to datetime-local format (YYYY-MM-DDTHH:mm)
                const year = endDate.getFullYear();
                const month = String(endDate.getMonth() + 1).padStart(2, '0');
                const day = String(endDate.getDate()).padStart(2, '0');
                const hours = String(endDate.getHours()).padStart(2, '0');
                const minutes = String(endDate.getMinutes()).padStart(2, '0');

                const formattedEndTime = `${year}-${month}-${day}T${hours}:${minutes}`;

                // Set the end time value
                endTimeInput.value = formattedEndTime;
            }
        });
    }

    // User Selection Functionality
    const userCheckboxes = document.querySelectorAll('.user-checkbox');
    const userSearch = document.getElementById('userSearch');
    const userList = document.getElementById('userList');
    const countText = document.getElementById('countText');

    // Update selected count
    function updateSelectedCount() {
        const checkedCount = document.querySelectorAll('.user-checkbox:checked').length;
        countText.textContent = checkedCount === 1 ? '1 user selected' : `${checkedCount} users selected`;
    }

    // Add event listeners to checkboxes
    userCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', updateSelectedCount);
    });

    // Search functionality
    if (userSearch) {
        userSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const userItems = document.querySelectorAll('.user-item');
            let visibleCount = 0;

            userItems.forEach(function(item) {
                const userName = item.getAttribute('data-user-name');
                const userEmail = item.getAttribute('data-user-email');

                if (userName.includes(searchTerm) || userEmail.includes(searchTerm)) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            // Show "no results" message if needed
            let noResultsMsg = userList.querySelector('.no-results');
            if (visibleCount === 0) {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('div');
                    noResultsMsg.className = 'no-results';
                    noResultsMsg.innerHTML = '<i class="mdi mdi-account-search"></i><br>No users found';
                    userList.appendChild(noResultsMsg);
                }
            } else {
                if (noResultsMsg) {
                    noResultsMsg.remove();
                }
            }
        });
    }

    // Initialize count on page load
    updateSelectedCount();

    // ========================================
    // Form Validation for User Selection
    // ========================================
    const meetingForm = document.querySelector('form');
    const userSelectionContainer = document.getElementById('userSelectionContainer');
    const userValidationError = document.getElementById('userValidationError');

    // Add form submit validation
    meetingForm.addEventListener('submit', function(e) {
        const checkedCount = document.querySelectorAll('.user-checkbox:checked').length;

        if (checkedCount === 0) {
            e.preventDefault();

            // Show error message
            userValidationError.style.display = 'block';
            userSelectionContainer.classList.add('is-invalid');

            // Scroll to the error
            userSelectionContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });

            // Show SweetAlert
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validation Error',
                    text: 'Please select at least one user to assign the meeting to.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#ffc107'
                });
            }

            return false;
        }

        // Hide error if validation passes
        userValidationError.style.display = 'none';
        userSelectionContainer.classList.remove('is-invalid');
    });

    // Remove error styling when user selects a checkbox
    userCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            const checkedCount = document.querySelectorAll('.user-checkbox:checked').length;
            if (checkedCount > 0) {
                userValidationError.style.display = 'none';
                userSelectionContainer.classList.remove('is-invalid');
            }
        });
    });
});
</script>
@endpush
