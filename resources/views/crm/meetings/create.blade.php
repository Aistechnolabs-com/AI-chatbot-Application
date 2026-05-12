@extends('layouts.master')

@section('title', 'Create Meeting')

@section('content')

<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title mb-1">Create New Meeting</h4>
    </div>
    <div class="col-md-6 text-md-end mb-3">
        <a href="{{ route('crm.meetings.index') }}" class="btn-outline-secondary btn">
            <i class="mdi mdi-arrow-left"></i> Back to Meetings
        </a>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <!-- Loading Overlay -->
                <div id="loadingOverlay" style="display: none;">
                    <div class="loading-content">
                        <div class="spinner-border text-light" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-3 text-white">Creating meeting...</p>
                        <p class="text-white-50 small">Please wait, this may take a few seconds</p>
                    </div>
                </div>

                <form action="{{ route('crm.meetings.store') }}" method="POST" id="meetingForm">
                    @csrf

                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="title" class="form-label">Meeting Title *</label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror" id="title"
                                    name="title" value="{{ old('title') }}" required>
                                @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="type" class="form-label">Meeting Type *</label>
                                <select class="form-select @error('type') is-invalid @enderror" id="type" name="type"
                                    required>
                                    @foreach($types as $type)
                                    <option value="{{ $type }}" {{ old('type') == $type ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $type)) }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('type')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Calendly Iframe Container -->
                    <div id="calendlyContainer" class="mb-4" style="display: none;">
                        <div class="card border-primary">
                            <div class="card-header bg-gradient-primary text-white">
                                <h5 class="mb-0"><i class="mdi mdi-calendar-clock"></i> Schedule Meeting via Calendly</h5>
                            </div>
                            <div class="card-body p-0">
                                {{-- Separate widgets for Alliance and AIS, toggled via JS.
                                     Only render a widget when its URL is configured to avoid
                                     "Calendly: Widget URL not set" errors. --}}
                                     @if(!empty($calendlyUrlAlliance))
                                     <div id="calendlyAllianceWidget"
                                          class="calendly-inline-widget"
                                          data-url="{{ $calendlyUrlAlliance }}"
                                          style="min-width:320px;height:700px;">
                                     </div>
                                 @endif

                                 @if(!empty($calendlyUrlAIS))
                                     <div id="calendlyAISWidget"
                                          class="calendly-inline-widget"
                                          data-url="{{ $calendlyUrlAIS }}"
                                          style="min-width:320px;height:700px; display:none;">
                                     </div>
                                 @endif

                            </div>
                        </div>
                        <div class="alert alert-info mt-3">
                            <i class="mdi mdi-information"></i> After scheduling the meeting in Calendly, you will be automatically redirected to the meeting details page.
                        </div>
                    </div>

                    <!-- Regular Form Fields Container -->
                    <div id="regularFormFields">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Client</label>
                                <div class="client-selection-container @error('client_id') is-invalid @enderror">
                                    <div class="search-box mb-2">
                                        <input type="text" class="form-control form-control-sm" id="clientSearch"
                                            placeholder="🔍 Search clients...">
                                    </div>
                                    <div class="client-list-wrapper">
                                        <div class="client-list" id="clientList">
                                            <div class="client-item" data-client-name="" data-client-email="">
                                                <label class="client-radio-label">
                                                    <input type="radio" name="client_id" value="" class="client-radio"
                                                        {{ old('client_id') == '' ? 'checked' : '' }}>
                                                    <span class="client-info">
                                                        <span class="client-avatar">
                                                            <i class="mdi mdi-close-circle"></i>
                                                        </span>
                                                        <span class="client-details">
                                                            <span class="client-name">No Client</span>
                                                            <span class="client-email">Optional selection</span>
                                                        </span>
                                                    </span>
                                                    <span class="radiomark">
                                                        <i class="mdi mdi-check-circle"></i>
                                                    </span>
                                                </label>
                                            </div>
                                            @foreach($clients as $client)
                                            <div class="client-item"
                                                data-client-name="{{ strtolower($client->full_name) }}"
                                                data-client-email="{{ strtolower($client->email ?? '') }}">
                                                <label class="client-radio-label">
                                                    <input type="radio" name="client_id" value="{{ $client->id }}"
                                                        class="client-radio"
                                                        {{ old('client_id') == $client->id ? 'checked' : '' }}>
                                                    <span class="client-info">
                                                        <span class="client-avatar">
                                                            <i class="mdi mdi-account-circle"></i>
                                                        </span>
                                                        <span class="client-details">
                                                            <span class="client-name">{{ $client->full_name }}</span>
                                                            <span
                                                                class="client-email">{{ $client->email ?? 'No email' }}</span>
                                                        </span>
                                                    </span>
                                                    <span class="radiomark">
                                                        <i class="mdi mdi-check-circle"></i>
                                                    </span>
                                                </label>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="selected-info" id="selectedClient">
                                        <i class="mdi mdi-account"></i> <span id="clientText">No client selected</span>
                                    </div>
                                </div>
                                @error('client_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="department_id" class="form-label">Department</label>
                                <select class="form-select @error('department_id') is-invalid @enderror" id="department_id" name="department_id">
                                    <option value="">Select Department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>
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
                                                        {{ in_array($user->id, old('user_ids', [])) ? 'checked' : '' }}>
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

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="start_time">Start Date & Time *</label>
                                <input type="text"
                                    class="form-control datetime-picker @error('start_time') is-invalid @enderror"
                                    id="start_time" name="start_time" value="{{ old('start_time') }}"
                                    placeholder="Select date and time" required readonly>
                                @error('start_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="end_time">End Date & Time *</label>
                                <input type="text"
                                    class="form-control datetime-picker @error('end_time') is-invalid @enderror"
                                    id="end_time" name="end_time" value="{{ old('end_time') }}"
                                    placeholder="Select date and time" required readonly>
                                @error('end_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- <div class="row">
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label class="form-label" for="meeting_date">Meeting Date (Optional)</label>
                                    <input type="date" class="form-control @error('meeting_date') is-invalid @enderror"
                                           id="meeting_date" name="meeting_date" value="{{ old('meeting_date') }}">
                    @error('meeting_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <small class="text-muted">Separate date field for quick filtering</small>
            </div>
        </div>
    </div> --}}

    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label" for="location">Location/Meeting Room</label>
                <div class="input-group">
                    <input type="text" class="form-control @error('location') is-invalid @enderror" id="location"
                        name="location" value="{{ old('location') }}"
                        placeholder="Meeting room, address, or video call link">
                    <button type="button" class="btn btn-gradient-info" id="generateMeetLinkBtn">
                        <i class="mdi mdi-video-plus"></i> Generate Meet Link
                    </button>
                </div>
                @error('location')
                <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                <small class="text-muted" id="googleConnectionStatus">
                    <i class="mdi mdi-loading mdi-spin"></i> Checking Google connection...
                </small>
            </div>
        </div>

        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label" for="status">Status *</label>
                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                    @foreach($statuses as $status)
                    <option value="{{ $status }}" {{ old('status') == $status ? 'selected' : '' }}>
                        {{ ucfirst($status) }}
                    </option>
                    @endforeach
                </select>
                @error('status')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
            rows="3" placeholder="Brief meeting description...">{{ old('description') }}</textarea>
        @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label class="form-label" for="agenda">Agenda</label>
        <textarea class="form-control @error('agenda') is-invalid @enderror" id="agenda" name="agenda" rows="4"
            placeholder="Meeting agenda, topics to discuss, objectives...">{{ old('agenda') }}</textarea>
        @error('agenda')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- <div class="mb-3">
                            <label class="form-label" for="minutes_of_meeting">Minutes of Meeting</label>
                            <textarea class="form-control @error('minutes_of_meeting') is-invalid @enderror"
                                      id="minutes_of_meeting" name="minutes_of_meeting" rows="4"
                                      placeholder="Meeting notes, decisions made, action items...">{{ old('minutes_of_meeting') }}</textarea>
    @error('minutes_of_meeting')
    <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div> --}}

<div class="">
    {{-- <button type="submit" class="btn btn-primary mb-3">
        <i class="mdi mdi-content-save"></i> Create Meeting
    </button> --}}

    <button type="submit" id="createMeetingBtn" class="btn btn-primary mb-3">
        <span id="btnText">Create Meeting</span>
        <span id="btnLoader" style="display: none;">
            <i class="mdi mdi-loading mdi-spin"></i> Creating...
        </span>
    </button>

    <a href="{{ route('crm.meetings.index') }}" class="btn btn-secondary mb-3">
        Cancel
    </a>
</div>
</div>
<!-- End Regular Form Fields -->
</form>
</div>
</div>
</div>
</div>

@endsection

@push('styles')
<!-- Flatpickr CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

<style>
/* Client Selection Container */
.client-selection-container {
    border: 1px solid #e0e0e0;
    border-radius: 8px;
    background: #ffffff;
    overflow: hidden;
}

.client-selection-container.is-invalid {
    border-color: #dc3545;
}

/* Client List Wrapper */
.client-list-wrapper {
    max-height: 280px;
    overflow-y: auto;
    overflow-x: hidden;
}

/* Client List */
.client-list {
    padding: 0;
    margin: 0;
}

/* Client Item */
.client-item {
    border-bottom: 1px solid #f0f0f0;
    transition: background-color 0.2s ease;
}

.client-item:last-child {
    border-bottom: none;
}

.client-item:hover {
    background-color: #f8f9fa;
}

/* Client Radio Label */
.client-radio-label {
    display: flex;
    align-items: center;
    padding: 12px 15px;
    margin: 0;
    cursor: pointer;
    position: relative;
    transition: all 0.2s ease;
}

.client-radio-label:hover {
    background-color: #fff3e0;
}

/* Hide default radio */
.client-radio {
    position: absolute;
    opacity: 0;
    cursor: pointer;
}

/* Client Info */
.client-info {
    display: flex;
    align-items: center;
    flex: 1;
    gap: 12px;
}

/* Client Avatar */
.client-avatar {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    font-size: 24px;
    flex-shrink: 0;
}

/* Client Details */
.client-details {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}

.client-name {
    font-weight: 500;
    color: #2c3e50;
    font-size: 14px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.client-email {
    font-size: 12px;
    color: #7f8c8d;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Radiomark */
.radiomark {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    border: 2px solid #ddd;
    border-radius: 50%;
    background: white;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

.radiomark i {
    font-size: 20px;
    color: white;
    opacity: 0;
    transition: opacity 0.2s ease;
}

/* Checked State for Radio */
.client-radio:checked~.client-info~.radiomark {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    border-color: #f093fb;
}

.client-radio:checked~.client-info~.radiomark i {
    opacity: 1;
}

.client-radio:checked~.client-info .client-avatar {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
}

/* Selected Info */
.selected-info {
    padding: 10px 15px;
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    font-weight: 500;
    font-size: 13px;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.selected-info i {
    font-size: 16px;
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

/* Button loading state */
#createMeetingBtn:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    pointer-events: none;
}

#createMeetingBtn.submitting {
    pointer-events: none;
}

/* Loading Overlay */
#loadingOverlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
}

#loadingOverlay .loading-content {
    text-align: center;
    padding: 30px;
    background: rgba(115, 102, 255, 0.2);
    border-radius: 15px;
    backdrop-filter: blur(10px);
}

#loadingOverlay .spinner-border {
    width: 3rem;
    height: 3rem;
    border-width: 0.3em;
}

/* Calendly Container Styles */
#calendlyContainer {
    animation: fadeIn 0.3s ease-in-out;
}

#calendlyContainer .card {
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

#calendlyContainer .card-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.bg-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

/* Calendly iframe container */
.calendly-inline-widget {
    border-radius: 0 0 8px 8px;
    overflow: hidden;
}
</style>
@endpush

@push('scripts')
<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<!-- Calendly Widget Script -->
<script type="text/javascript" src="https://assets.calendly.com/assets/external/widget.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ========================================
    // Variable Declarations (Declared once at the top)
    // ========================================
    const typeSelect = document.getElementById('type');
    const calendlyContainer = document.getElementById('calendlyContainer');
    const regularFormFields = document.getElementById('regularFormFields');
    const meetingForm = document.getElementById('meetingForm');
    const createMeetingBtn = document.getElementById('createMeetingBtn');
    const btnText = document.getElementById('btnText');
    const btnLoader = document.getElementById('btnLoader');
    const loadingOverlay = document.getElementById('loadingOverlay');
    const userSelectionContainer = document.getElementById('userSelectionContainer');
    const userValidationError = document.getElementById('userValidationError');
    const calendlyAllianceWidget = document.getElementById('calendlyAllianceWidget');
    const calendlyAISWidget = document.getElementById('calendlyAISWidget');
    // ========================================
    // Calendly Integration
    // ========================================

    // Function to toggle form display based on meeting type
    function toggleFormDisplay() {
        const selectedType = typeSelect.value;

        const isCalendlyType = selectedType === 'calendly_alliance' || selectedType === 'calendly_ais';

        if (isCalendlyType) {
            // Guard: if the selected Calendly type has no configured widget/URL, show a message and revert.
            if (selectedType === 'calendly_alliance' && !calendlyAllianceWidget) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Calendly not configured',
                        text: 'Calendly (Alliance) URL is not configured. Please contact admin or update .env.',
                    });
                } else {
                    alert('Calendly (Alliance) URL is not configured.');
                }
                typeSelect.value = 'call';
                calendlyContainer.style.display = 'none';
                regularFormFields.style.display = 'block';
                createMeetingBtn.style.display = 'inline-block';
                return;
            }
            if (selectedType === 'calendly_ais' && !calendlyAISWidget) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Calendly not configured',
                        text: 'Calendly (AIS) URL is not configured. Please contact admin or update .env.',
                    });
                } else {
                    alert('Calendly (AIS) URL is not configured.');
                }
                typeSelect.value = 'call';
                calendlyContainer.style.display = 'none';
                regularFormFields.style.display = 'block';
                createMeetingBtn.style.display = 'inline-block';
                return;
            }

            // Show Calendly iframe, hide regular form fields and submit button
            calendlyContainer.style.display = 'block';
            regularFormFields.style.display = 'none';
            createMeetingBtn.style.display = 'none';

             // Toggle correct Calendly widget (Alliance vs AIS)
             if (calendlyAllianceWidget && calendlyAISWidget) {
                if (selectedType === 'calendly_alliance') {
                    calendlyAllianceWidget.style.display = 'block';
                    calendlyAISWidget.style.display = 'none';
                } else if (selectedType === 'calendly_ais') {
                    calendlyAllianceWidget.style.display = 'none';
                    calendlyAISWidget.style.display = 'block';
                }
            }


            // Make form fields not required when using Calendly
            document.querySelectorAll('#regularFormFields [required]').forEach(field => {
                field.removeAttribute('required');
            });
        } else {
            // Show regular form fields, hide Calendly iframe
            calendlyContainer.style.display = 'none';
            regularFormFields.style.display = 'block';
            createMeetingBtn.style.display = 'inline-block';

            // Restore required attributes
            document.getElementById('start_time').setAttribute('required', 'required');
            document.getElementById('end_time').setAttribute('required', 'required');
        }
    }

    // Listen for type selection change
    typeSelect.addEventListener('change', toggleFormDisplay);

    // Initialize on page load
    toggleFormDisplay();

    // Listen for Calendly event scheduled
    window.addEventListener('message', function(e) {
        if (e.origin === "https://calendly.com" && e.data.event && e.data.event === 'calendly.event_scheduled') {
            console.log('Calendly event scheduled:', e.data);

            // Show loading overlay
            loadingOverlay.style.display = 'flex';

            // Store the event URI for later use
            const eventUri = e.data.payload.event.uri;

            // Poll for the meeting to be created in our system
            let pollCount = 0;
            const maxPolls = 30; // 30 seconds max

            const pollInterval = setInterval(function() {
                pollCount++;

                fetch('/api/check-calendly-meeting?event_uri=' + encodeURIComponent(eventUri), {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.meeting_id) {
                        clearInterval(pollInterval);
                        // Redirect to meeting details page
                        window.location.href = '/crm/meetings/' + data.meeting_id;
                    } else if (pollCount >= maxPolls) {
                        clearInterval(pollInterval);
                        loadingOverlay.style.display = 'none';

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'info',
                                title: 'Meeting Scheduled',
                                text: 'Your meeting has been scheduled in Calendly. It will appear in the meetings list shortly.',
                                confirmButtonText: 'Go to Meetings'
                            }).then(() => {
                                window.location.href = '/crm/meetings';
                            });
                        } else {
                            alert('Meeting scheduled successfully!');
                            window.location.href = '/crm/meetings';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error checking meeting:', error);
                    if (pollCount >= maxPolls) {
                        clearInterval(pollInterval);
                        loadingOverlay.style.display = 'none';
                        window.location.href = '/crm/meetings';
                    }
                });
            }, 1000); // Check every second
        }
    });
    // Initialize datetime pickers
    const startTimePicker = flatpickr("#start_time", {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        time_24hr: false,
        minuteIncrement: 15,
        defaultDate: null,
        minDate: "today", // Prevent selecting past dates
        onChange: function(selectedDates, dateStr, instance) {
            // Set minimum date for end time to be after start time
            if (selectedDates.length > 0) {
                endTimePicker.set('minDate', selectedDates[0]);

                // Always auto-set end time to 60 minutes (1 hour) after start time
                const endDate = new Date(selectedDates[0]);
                endDate.setMinutes(endDate.getMinutes() + 60);
                endTimePicker.setDate(endDate);
            }
        }
    });

    const endTimePicker = flatpickr("#end_time", {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        time_24hr: false,
        minuteIncrement: 15,
        defaultDate: null,
        minDate: "today" // Prevent selecting past dates
    });

    // Add calendar icon click handler
    document.querySelectorAll('.datetime-picker').forEach(function(input) {
        input.style.cursor = 'pointer';
    });

    // Client Selection Functionality
    const clientRadios = document.querySelectorAll('.client-radio');
    const clientSearch = document.getElementById('clientSearch');
    const clientList = document.getElementById('clientList');
    const clientText = document.getElementById('clientText');

    // Update selected client display
    function updateSelectedClient() {
        const selectedRadio = document.querySelector('.client-radio:checked');
        if (selectedRadio) {
            const label = selectedRadio.closest('.client-radio-label');
            const clientName = label.querySelector('.client-name').textContent;

            if (selectedRadio.value === '') {
                clientText.textContent = 'No client selected';
            } else {
                clientText.textContent = clientName;
            }
        } else {
            clientText.textContent = 'No client selected';
        }
    }

    // Add event listeners to radio buttons
    clientRadios.forEach(function(radio) {
        radio.addEventListener('change', updateSelectedClient);
    });

    // Client search functionality
    if (clientSearch) {
        clientSearch.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const clientItems = document.querySelectorAll('.client-item');
            let visibleCount = 0;

            clientItems.forEach(function(item) {
                const clientName = item.getAttribute('data-client-name');
                const clientEmail = item.getAttribute('data-client-email');

                // Always show "No Client" option
                if (clientName === '' && clientEmail === '') {
                    item.style.display = '';
                    visibleCount++;
                } else if (clientName.includes(searchTerm) || clientEmail.includes(
                    searchTerm)) {
                    item.style.display = '';
                    visibleCount++;
                } else {
                    item.style.display = 'none';
                }
            });

            // Show "no results" message if needed
            let noResultsMsg = clientList.querySelector('.no-results');
            if (visibleCount <= 1) { // Only "No Client" option visible
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('div');
                    noResultsMsg.className = 'no-results';
                    noResultsMsg.innerHTML =
                        '<i class="mdi mdi-account-search"></i><br>No clients found';
                    clientList.appendChild(noResultsMsg);
                }
            } else {
                if (noResultsMsg) {
                    noResultsMsg.remove();
                }
            }
        });
    }

    // Initialize client display on page load
    updateSelectedClient();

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
    // Form Validation for User Selection & Button Protection
    // ========================================
    // Variables already declared at the top of DOMContentLoaded

    // Flag to prevent multiple submissions
    let isSubmitting = false;

    // Check if page was reloaded due to validation errors
    // If so, ensure button is enabled and loader is hidden
    window.addEventListener('pageshow', function(event) {
        if (event.persisted || (window.performance && window.performance.navigation.type === 2)) {
            // Page was loaded from cache (back button) - reset button
            isSubmitting = false;
            createMeetingBtn.disabled = false;
            createMeetingBtn.classList.remove('submitting');
            btnText.style.display = 'inline';
            btnLoader.style.display = 'none';
            loadingOverlay.style.display = 'none';
        }
    });

    // Reset button on page load if there are validation errors
    @if ($errors->any())
        isSubmitting = false;
        createMeetingBtn.disabled = false;
        createMeetingBtn.classList.remove('submitting');
        btnText.style.display = 'inline';
        btnLoader.style.display = 'none';
        loadingOverlay.style.display = 'none';
    @endif

    // Handle form submission with validation and loader
    meetingForm.addEventListener('submit', function(e) {
        console.log('Form submit triggered');

        // Prevent form submission if Calendly type is selected
        if (typeSelect.value === 'calendly_alliance' || typeSelect.value === 'calendly_ais'){
            console.log('Calendly type selected - form submission blocked');
            e.preventDefault();
            e.stopPropagation();
            return false;
        }

        // Prevent multiple submissions
        if (isSubmitting) {
            console.log('Already submitting, blocking');
            e.preventDefault();
            e.stopPropagation();
            return false;
        }

        // Validate user selection
        const checkedCount = document.querySelectorAll('.user-checkbox:checked').length;
        console.log('Checked users count:', checkedCount);

        if (checkedCount === 0) {
            console.log('Validation failed - no users selected');
            e.preventDefault();

            // Show error message
            if (userValidationError) {
                userValidationError.style.display = 'block';
            }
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

        console.log('Validation passed, showing loader');

        // Mark as submitting
        isSubmitting = true;

        // Hide error if validation passes
        if (userValidationError) {
            userValidationError.style.display = 'none';
        }
        userSelectionContainer.classList.remove('is-invalid');

        // Show loader on button IMMEDIATELY
        createMeetingBtn.disabled = true;
        createMeetingBtn.classList.add('submitting');
        btnText.style.display = 'none';
        btnLoader.style.display = 'inline';

        // Show full-screen loading overlay
        loadingOverlay.style.display = 'flex';

        console.log('Form will submit now');

        // Allow form to submit naturally
        return true;
    });

    // Remove error styling when user selects a checkbox
    userCheckboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            const checkedCount = document.querySelectorAll('.user-checkbox:checked').length;
            if (checkedCount > 0) {
                if (userValidationError) {
                    userValidationError.style.display = 'none';
                }
                userSelectionContainer.classList.remove('is-invalid');
            }
        });
    });

    // ========================================
    // Google Meet Link Generation
    // ========================================

    const generateMeetBtn = document.getElementById('generateMeetLinkBtn');
    const locationInput = document.getElementById('location');
    const googleStatusEl = document.getElementById('googleConnectionStatus');
    let isGoogleConnected = false;

    // Check Google connection status on page load
    checkGoogleConnection();

    function checkGoogleConnection() {
        fetch('{{ route("google.check-connection") }}', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                isGoogleConnected = data.connected && !data.expired;
                updateGoogleStatus(data.connected, data.expired);
            }
        })
        .catch(error => {
            console.error('Error checking Google connection:', error);
            googleStatusEl.innerHTML = '<i class="mdi mdi-alert-circle text-danger"></i> <span class="text-danger">Error checking connection</span>';
        });
    }

    function updateGoogleStatus(connected, expired) {
        if (connected && !expired) {
            googleStatusEl.innerHTML = '<i class="mdi mdi-check-circle text-success"></i> <span class="text-success">Google account connected</span>';
            generateMeetBtn.disabled = false;
        } else if (expired) {
            googleStatusEl.innerHTML = '<i class="mdi mdi-alert-circle text-warning"></i> <span class="text-warning">Google authorization expired - <a href="{{ route("google.auth") }}">Reconnect</a></span>';
            generateMeetBtn.disabled = true;
        } else {
            googleStatusEl.innerHTML = '<i class="mdi mdi-information-outline text-info"></i> <span class="text-muted">Not connected - <a href="{{ route("google.auth") }}">Connect Google Account</a></span>';
            generateMeetBtn.disabled = true;
        }
    }

    // Generate Meet Link button click handler
    generateMeetBtn.addEventListener('click', function() {
        if (!isGoogleConnected) {
            Swal.fire({
                icon: 'info',
                title: 'Connect Google Account',
                html: 'You need to connect your Google account first to generate Meet links.<br><br>Click "Connect" to authorize access.',
                showCancelButton: true,
                confirmButtonText: 'Connect Google',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '{{ route("google.auth") }}';
                }
            });
            return;
        }

        // Validate required fields
        const title = document.getElementById('title').value;
        const startTime = document.getElementById('start_time').value;
        const endTime = document.getElementById('end_time').value;

        if (!title || !startTime || !endTime) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please fill in the meeting title, start time, and end time before generating a Meet link.',
                confirmButtonText: 'OK'
            });
            return;
        }

        // Get selected users' emails for attendees
        const selectedUsers = [];
        document.querySelectorAll('.user-checkbox:checked').forEach(checkbox => {
            const email = checkbox.getAttribute('data-user-email');
            if (email) {
                selectedUsers.push(email);
            }
        });

        // Show loading state
        const originalBtnText = generateMeetBtn.innerHTML;
        generateMeetBtn.disabled = true;
        generateMeetBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Generating...';

        // Send request to generate Meet link
        fetch('{{ route("google.generate-meet-link") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                title: title,
                start_datetime: startTime,
                end_datetime: endTime,
                description: document.getElementById('description').value,
                attendees: selectedUsers
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Set the Meet link in the location field
                locationInput.value = data.meet_link;

                Swal.fire({
                    icon: 'success',
                    title: 'Meet Link Generated!',
                    html: `<p><strong>✅ Event added to your Google Calendar!</strong></p>
                           <p class="mt-2">Google Meet link has been added to the location field.</p>
                           <p class="mt-2"><strong>Meet Link:</strong><br>
                           <a href="${data.meet_link}" target="_blank" style="color: #667eea; text-decoration: underline;">${data.meet_link}</a></p>
                           ${data.event_link ? `<p class="mt-2">
                           <a href="${data.event_link}" target="_blank" class="btn btn-sm btn-outline-primary" style="display: inline-block; padding: 5px 15px; margin-top: 10px;">
                               📅 View in Google Calendar
                           </a></p>` : ''}
                           ${selectedUsers.length > 0 ? '<p class="text-muted small mt-2">📧 Calendar invitations have been sent to selected attendees.</p>' : ''}`,
                    confirmButtonText: 'Great!',
                    width: '600px',
                    timer: 8000
                });
            } else if (data.needs_auth) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Authorization Required',
                    text: data.message,
                    showCancelButton: true,
                    confirmButtonText: 'Connect Google',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '{{ route("google.auth") }}';
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Generation Failed',
                    text: data.message || 'Failed to generate Meet link. Please try again.',
                    confirmButtonText: 'OK'
                });
            }
        })
        .catch(error => {
            console.error('Error generating Meet link:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while generating the Meet link. Please try again.',
                confirmButtonText: 'OK'
            });
        })
        .finally(() => {
            // Restore button state
            generateMeetBtn.disabled = false;
            generateMeetBtn.innerHTML = originalBtnText;
        });
    });
});
</script>
@endpush
