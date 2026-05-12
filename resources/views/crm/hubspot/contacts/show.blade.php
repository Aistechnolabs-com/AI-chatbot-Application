@extends('layouts.master')

@section('title', 'Contact Details')

@push('styles')
    <style>
        body {
            background-color: #f5f8fa;
        }

        .hubspot-container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 0;
        }

        .contact-header {
            background: #fff;
            border-bottom: 1px solid #cbd6e2;
            padding: 20px 30px;
            margin-bottom: 0;
        }

        .contact-title {
            font-size: 28px;
            font-weight: 600;
            color: #33475b;
            margin-bottom: 8px;
        }

        .contact-subtitle {
            font-size: 14px;
            color: #6d7580;
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }

        .action-buttons-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 8px 16px;
            border-radius: 4px;
            font-size: 14px;
            font-weight: 500;
            border: 1px solid #cbd6e2;
            background: #fff;
            color: #33475b;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
        }

        .action-btn:hover {
            background: #f5f8fa;
            border-color: #7c98b6;
            color: #33475b;
        }

        .main-content-area {
            display: flex;
            gap: 0;
            background: #f5f8fa;
        }

        .left-sidebar,
        .right-sidebar {
            width: 320px;
            background: #fff;
            padding: 20px;
            height: calc(100vh - 180px);
            overflow-y: auto;
            position: sticky;
            top: 0;
        }

        .left-sidebar {
            border-right: 1px solid #cbd6e2;
        }

        .right-sidebar {
            border-left: 1px solid #cbd6e2;
        }

        .sidebar-section-title {
            font-size: 12px;
            font-weight: 700;
            color: #6d7580;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .info-item {
            margin-bottom: 16px;
            padding-bottom: 16px;
            border-bottom: 1px solid #eaf0f6;
        }

        .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-size: 12px;
            color: #6d7580;
            margin-bottom: 4px;
            font-weight: 500;
        }

        .info-value {
            font-size: 14px;
            color: #33475b;
            font-weight: 500;
        }

        .center-content {
            flex: 1;
            padding: 20px 30px;
            max-width: calc(100% - 640px);
            height: calc(100vh - 180px);
            overflow-y: auto;
        }

        .tab-navigation {
            background: #fff;
            border-radius: 8px;
            border: 1px solid #cbd6e2;
            margin-bottom: 20px;
        }

        .nav-tabs-hubspot {
            border-bottom: 1px solid #eaf0f6;
            padding: 0 20px;
            display: flex;
            gap: 5px;
        }

        .nav-tabs-hubspot .nav-link {
            border: none;
            border-bottom: 3px solid transparent;
            padding: 16px 20px;
            font-size: 14px;
            font-weight: 600;
            color: #6d7580;
            background: transparent;
            border-radius: 0;
        }

        .nav-tabs-hubspot .nav-link:hover {
            color: #33475b;
            border-bottom-color: #cbd6e2;
        }

        .nav-tabs-hubspot .nav-link.active {
            color: #0091ae;
            border-bottom-color: #0091ae;
            background: transparent;
        }

        .timeline-section,
        .activity-filters,
        .data-table-container {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #cbd6e2;
        }

        .timeline-section + .timeline-section {
            margin-top: 20px;
        }

        .sidebar-card {
            margin-bottom: 25px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eaf0f6;
        }

        .sidebar-card:last-child {
            border-bottom: none;
        }

        .sidebar-card-title {
            font-size: 14px;
            font-weight: 600;
            color: #33475b;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sidebar-badge {
            background: #f5f8fa;
            color: #516f90;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .empty-state {
            text-align: center;
            padding: 30px 20px;
        }

        .empty-state-text {
            font-size: 13px;
            color: #6d7580;
            line-height: 1.5;
        }

        .filter-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            border: 1px solid #cbd6e2;
            background: #fff;
            color: #33475b;
        }

        .filter-tab.active {
            background: #0091ae;
            color: #fff;
            border-color: #0091ae;
        }

        .filter-row {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        @media (max-width: 1200px) {
            .right-sidebar {
                display: none;
            }
            .center-content {
                max-width: calc(100% - 320px);
            }
        }

        @media (max-width: 992px) {
            .main-content-area {
                flex-direction: column;
            }
            .left-sidebar,
            .center-content {
                width: 100%;
                max-width: 100%;
                height: auto;
                position: relative;
            }
            .left-sidebar {
                border-right: none;
                border-bottom: 1px solid #cbd6e2;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $fullName = trim(($contact->first_name ?? '') . ' ' . ($contact->last_name ?? ''));
        $initials = strtoupper(substr($contact->first_name ?? 'C', 0, 1) . substr($contact->last_name ?? '', 0, 1));
        $crmCompanyName = $contact->crmCompany?->name;
        $companyName = $contact->company?->company_name ?? null;
        $companies = collect([$crmCompanyName, $companyName])->filter()->unique()->values();
        $hasMeetingCreate = Route::has('meetings.create');
        $contactCompanyId = $contact->company_id;
        $contactDepartmentId = $contact->department_id;
        $contactClientId = $contact->client_id;
        $currentUser = auth()->user();
        $contactDepartmentName = $contact->department?->department_name ?? '—';
        $contactCompanyLabel = $contact->company?->company_name ?? $crmCompanyName ?? '—';
        $contactDisplay = $fullName ?: ($contact->email ?? 'Contact');
        $departmentCrmCompanies = $contactDepartmentId ? $crmCompanies->where('department_id', $contactDepartmentId) : $crmCompanies;
        $departmentDeals = $contactDepartmentId ? $deals->where('department_id', $contactDepartmentId) : $deals;
        $departmentTickets = $contactDepartmentId ? $tickets->where('department_id', $contactDepartmentId) : $tickets;
        $meetingClients = $meetingFormData['clients'] ?? collect();
        $meetingDepartments = $meetingFormData['departments'] ?? collect();
        $meetingUsers = $meetingFormData['users'] ?? collect();
        $departmentAssignees = $contactDepartmentId
            ? $assignees->filter(fn ($assignee) => $assignee->departments->contains('id', $contactDepartmentId))
            : collect();
        $ownersByDepartment = $owners
            ->flatMap(function ($owner) {
                return $owner->departments->map(function ($department) use ($owner) {
                    return [
                        'department_id' => $department->id,
                        'id' => $owner->id,
                        'name' => $owner->name,
                    ];
                });
            })
            ->groupBy('department_id')
            ->map(function ($items) {
                return $items
                    ->unique('id')
                    ->map(function ($item) {
                        return [
                            'id' => $item['id'],
                            'name' => $item['name'],
                        ];
                    })
                    ->values();
            });
        $assigneesByDepartment = $assignees
            ->flatMap(function ($assignee) {
                return $assignee->departments->map(function ($department) use ($assignee) {
                    return [
                        'department_id' => $department->id,
                        'id' => $assignee->id,
                        'name' => $assignee->name,
                    ];
                });
            })
            ->groupBy('department_id')
            ->map(function ($items) {
                return $items
                    ->unique('id')
                    ->map(function ($item) {
                        return [
                            'id' => $item['id'],
                            'name' => $item['name'],
                        ];
                    })
                    ->values();
            });
        $crmCompaniesByDepartment = $crmCompanies->groupBy('department_id')->map(fn ($items) => $items->map(fn ($company) => [
            'id' => $company->id,
            'name' => $company->name,
        ])->values());
        $dealsByDepartment = $deals->groupBy('department_id')->map(fn ($items) => $items->map(fn ($deal) => [
            'id' => $deal->id,
            'name' => $deal->name,
        ])->values());
        $ticketsByDepartment = $tickets->groupBy('department_id')->map(fn ($items) => $items->map(fn ($ticket) => [
            'id' => $ticket->id,
            'name' => $ticket->name,
        ])->values());
    @endphp

    <div class="hubspot-container" data-activities-url="{{ route('crm.hubspot.contacts.activities', $contact) }}">
        <div class="contact-header">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="flex-grow-1">
                    <h1 class="contact-title">{{ $fullName ?: 'Contact' }}</h1>
                    <div class="contact-subtitle">
                        <span>{{ $contact->job_title ?? '—' }}</span>
                        <span>{{ $crmCompanyName ?? '—' }}</span>
                        <span>{{ $contact->mobile_phone ?? '—' }}</span>
                    </div>
                </div>
                <a href="{{ route('crm.hubspot.contacts.index') }}" class="action-btn">
                    Back
                </a>
            </div>

            <div class="action-buttons-row">
                @can('edit crm contacts')
                    <a href="{{ route('crm.hubspot.contacts.edit', $contact) }}" class="action-btn">Edit</a>
                @endcan
                @can('create crm mail')
                    <button type="button" class="action-btn" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="email">Email</button>
                @endcan
                @can('create crm calls')
                    <button type="button" class="action-btn" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="call">Call</button>
                @endcan
                @can('create crm tasks')
                    <button type="button" class="action-btn" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="task">Task</button>
                @endcan
                @can('create crm notes')
                    <button type="button" class="action-btn" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="note">Note</button>
                @endcan
                @if($hasMeetingCreate)
                    @can('create meetings')
                        <button type="button" class="action-btn" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="meeting">Meeting</button>
                    @endcan
                @endif
            </div>
        </div>

        <div class="main-content-area">
            <div class="left-sidebar">
                <div class="sidebar-section-title">
                    <span>About this contact</span>
                </div>
                <div class="info-item">
                    <div class="info-label">Initials</div>
                    <div class="info-value">{{ $initials }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Owner</div>
                    <div class="info-value">{{ $contact->owner?->name ?? '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value">{{ $contact->email ?? '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Mobile phone</div>
                    <div class="info-value">{{ $contact->mobile_phone ?? '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Skype</div>
                    <div class="info-value">{{ $contact->skype ?? '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Country/Region</div>
                    <div class="info-value">{{ $contact->country_region ?? '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">CRM Company</div>
                    <div class="info-value">{{ $crmCompanyName ?? '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Lead status</div>
                    <div class="info-value">{{ $contact->leadStatusOption?->label ?? '—' }}</div>
                </div>
                <div class="info-item">
                    <div class="info-label">Last updated</div>
                    <div class="info-value">{{ $contact->updated_at?->format('M d, Y g:i A') ?? '—' }}</div>
                </div>
            </div>

            <div class="center-content">
                <div class="tab-navigation">
                    <ul class="nav nav-tabs-hubspot" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#overview-tab"
                                type="button" role="tab">Overview</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#activities-tab"
                                type="button" role="tab">Activities</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#intelligence-tab"
                                type="button" role="tab">Intelligence</button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="overview-tab" role="tabpanel">
                        <div class="timeline-section mb-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <h6 class="mb-3">Data highlights</h6>
                                <button type="button" class="btn btn-light btn-sm">⚙</button>
                            </div>
                            <div class="row g-3 text-muted small">
                                <div class="col-6">
                                    <div class="text-uppercase text-muted small">Create date</div>
                                    <div>{{ $contact->created_at?->format('m/d/Y g:i A') ?? '—' }}</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-uppercase text-muted small">Lifecycle stage</div>
                                    <div>{{ $contact->lifecycle_stage ?? 'Lead' }}</div>
                                </div>
                                <div class="col-6">
                                    <div class="text-uppercase text-muted small">Last activity date</div>
                                    <div>{{ $contact->last_activity_at?->format('m/d/Y g:i A') ?? '—' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="timeline-section">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="mb-0">Recent activities</h6>
                                <button type="button" class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                    Add activities
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    @can('create crm mail')
                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="email">Email</button></li>
                                    @endcan
                                    @can('create crm calls')
                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="call">Call</button></li>
                                    @endcan
                                    @can('create crm tasks')
                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="task">Task</button></li>
                                    @endcan
                                    @can('create crm notes')
                                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="note">Note</button></li>
                                    @endcan
                                    @if($hasMeetingCreate)
                                        @can('create meetings')
                                            <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="meeting">Meeting</button></li>
                                        @endcan
                                    @endif
                                </ul>
                            </div>

                            <div class="filter-row mb-3">
                                <span class="badge bg-light text-dark">All time so far</span>
                                <span class="badge bg-light text-dark" data-activity-count>Activity ({{ $activityFeed->count() }})</span>
                            </div>

                            <div data-activity-list="recent">
                                @if($activityFeed->isEmpty())
                                    <div class="text-muted small" data-activity-empty>No activities match the current filters.</div>
                                @else
                                    <div class="list-group list-group-flush" id="recent-activities-list">
                                        @foreach($activityFeed->take(5) as $activity)
                                            <div class="list-group-item px-0">
                                                <div class="d-flex justify-content-between">
                                                    <div>
                                                        <div class="fw-semibold">{{ $activity['title'] }}</div>
                                                        <div class="text-muted small text-capitalize">{{ $activity['type'] }}</div>
                                                        @if($activity['summary'])
                                                            <div class="text-muted small">{{ $activity['summary'] }}</div>
                                                        @endif
                                                    </div>
                                                    <div class="text-muted small">
                                                        {{ $activity['date']?->format('M d, Y g:i A') ?? '—' }}
                                                    </div>
                                                </div>
                                                @if($activity['route'])
                                                    <a href="{{ $activity['route'] }}" class="small">View details</a>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="activities-tab" role="tabpanel">
                        <div class="activity-filters mb-3">
                            <div class="filter-tabs" role="tablist">
                                <button class="filter-tab active" data-bs-toggle="tab" data-bs-target="#activity-subtab"
                                    type="button" role="tab">Activity</button>
                                <button class="filter-tab" data-bs-toggle="tab" data-bs-target="#notes-subtab"
                                    type="button" role="tab">Notes</button>
                                <button class="filter-tab" data-bs-toggle="tab" data-bs-target="#emails-subtab"
                                    type="button" role="tab">Emails</button>
                                <button class="filter-tab" data-bs-toggle="tab" data-bs-target="#calls-subtab"
                                    type="button" role="tab">Calls</button>
                                <button class="filter-tab" data-bs-toggle="tab" data-bs-target="#tasks-subtab"
                                    type="button" role="tab">Tasks</button>
                                <button class="filter-tab" data-bs-toggle="tab" data-bs-target="#meetings-subtab"
                                    type="button" role="tab">Meetings</button>
                            </div>
                        </div>

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="activity-subtab" role="tabpanel">
                                <div class="timeline-section">
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        <span class="badge bg-light text-dark">All upcoming</span>
                                        <span class="badge bg-light text-dark" data-activity-count>Activity ({{ $activityFeed->count() }})</span>
                                    </div>
                                    <div data-activity-list="feed">
                                        @if($activityFeed->isEmpty())
                                            <div class="text-muted small" data-activity-empty>No activities match the current filters.</div>
                                        @else
                                            <div class="list-group list-group-flush" id="activity-feed-list">
                                                @foreach($activityFeed->take(20) as $activity)
                                                    <div class="list-group-item px-0">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <div class="fw-semibold">{{ $activity['title'] }}</div>
                                                                <div class="text-muted small text-capitalize">{{ $activity['type'] }}</div>
                                                                @if($activity['summary'])
                                                                    <div class="text-muted small">{{ $activity['summary'] }}</div>
                                                                @endif
                                                                @if($activity['meta'])
                                                                    <div class="text-muted small">Owner: {{ $activity['meta'] }}</div>
                                                                @endif
                                                            </div>
                                                            <div class="text-muted small">
                                                                {{ $activity['date']?->format('M d, Y g:i A') ?? '—' }}
                                                            </div>
                                                        </div>
                                                        @if($activity['route'])
                                                            <a href="{{ $activity['route'] }}" class="small">View details</a>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="notes-subtab" role="tabpanel">
                                <div class="timeline-section">
                                    <div class="d-flex justify-content-end mb-3">
                                        @can('create crm notes')
                                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="note">Create Note</button>
                                        @endcan
                                    </div>
                                    <div data-record-list="notes" data-empty-text="Take notes about this record to keep track of important info.">
                                        @if($notes->isEmpty())
                                            <div class="text-muted small">
                                                Take notes about this record to keep track of important info.
                                            </div>
                                        @else
                                            <div class="list-group list-group-flush">
                                                @foreach($notes->take(10) as $note)
                                                    <div class="list-group-item px-0">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <div class="fw-semibold">{{ $note->title }}</div>
                                                                <div class="text-muted small">{{ $note->description ?? '—' }}</div>
                                                            </div>
                                                            <div class="text-muted small">
                                                                {{ $note->updated_at?->format('M d, Y g:i A') ?? '—' }}
                                                            </div>
                                                        </div>
                                                        <a href="{{ route('crm.hubspot.notes.show', $note) }}" class="small">View details</a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="emails-subtab" role="tabpanel">
                                <div class="timeline-section">
                                    <div class="d-flex justify-content-end gap-2 mb-3">
                                        {{-- <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="email">Log Email</button> --}}
                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="email">Create Email</button>
                                    </div>
                                    <div data-record-list="emails" data-empty-text="Send emails to a contact from this record. Or log emails in HubSpot from your email client.">
                                        @if($threads->isEmpty())
                                            <div class="text-muted small">
                                                Send emails to a contact from this record. Or log emails in HubSpot from your email client.
                                            </div>
                                        @else
                                            <div class="list-group list-group-flush">
                                                @foreach($threads->take(10) as $thread)
                                                    <div class="list-group-item px-0">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <div class="fw-semibold">{{ $thread->subject ?? 'Email thread' }}</div>
                                                                <div class="text-muted small">
                                                                    {{ $thread->last_message_at?->format('M d, Y g:i A') ?? '—' }}
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <a href="{{ route('crm.hubspot.mail.show', $thread) }}" class="small">View details</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="calls-subtab" role="tabpanel">
                                <div class="timeline-section">
                                    <div class="d-flex justify-content-end gap-2 mb-3">
                                        {{-- <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="call">Log Call</button> --}}
                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="call">Create call</button>
                                    </div>
                                    <div data-record-list="calls" data-empty-text="No calls logged for this record.">
                                        @if($calls->isEmpty())
                                            <div class="text-muted small">No calls logged for this record.</div>
                                        @else
                                            <div class="list-group list-group-flush">
                                                @foreach($calls->take(10) as $call)
                                                    <div class="list-group-item px-0">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <div class="fw-semibold">{{ $call->subject ?: 'Logged call' }}</div>
                                                                <div class="text-muted small">{{ $call->notes ?? '—' }}</div>
                                                            </div>
                                                            <div class="text-muted small">
                                                                {{ ($call->started_at ?? $call->created_at)?->format('M d, Y g:i A') ?? '—' }}
                                                            </div>
                                                        </div>
                                                        <a href="{{ route('crm.hubspot.calls.show', $call) }}" class="small">View details</a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="tasks-subtab" role="tabpanel">
                                <div class="timeline-section">
                                    <div class="d-flex justify-content-end mb-3">
                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="task">Create Task</button>
                                    </div>
                                    <div data-record-list="tasks" data-empty-text="No tasks match the current filters.">
                                        @if($tasks->isEmpty())
                                            <div class="text-muted small">No tasks match the current filters.</div>
                                        @else
                                            <div class="list-group list-group-flush">
                                                @foreach($tasks->take(10) as $task)
                                                    <div class="list-group-item px-0">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <div class="fw-semibold">{{ $task->title }}</div>
                                                                <div class="text-muted small">
                                                                    {{ $task->status ? ucfirst(str_replace('_', ' ', $task->status)) : '—' }}
                                                                </div>
                                                            </div>
                                                            <div class="text-muted small">
                                                                {{ ($task->updated_at ?? $task->created_at)?->format('M d, Y g:i A') ?? '—' }}
                                                            </div>
                                                        </div>
                                                        <a href="{{ route('crm.hubspot.tasks.show', $task) }}" class="small">View details</a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="tab-pane fade" id="meetings-subtab" role="tabpanel">
                                <div class="timeline-section">
                                    <div class="d-flex justify-content-end gap-2 mb-3">
                                        @if($hasMeetingCreate)
                                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="meeting">Log Meeting</button>
                                            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="meeting">Create Meeting</button>
                                        @else
                                            <button type="button" class="btn btn-outline-primary btn-sm" disabled>Log Meeting</button>
                                            <button type="button" class="btn btn-primary btn-sm" disabled>Create Meeting</button>
                                        @endif
                                    </div>
                                    <div data-record-list="meetings" data-empty-text="Schedule a meeting with a contact from this record. Or log a meeting activity to keep track of your meeting and notes.">
                                        @if($meetings->isEmpty())
                                            <div class="text-muted small">
                                                Schedule a meeting with a contact from this record. Or log a meeting activity to keep track of your meeting and notes.
                                            </div>
                                        @else
                                            <div class="list-group list-group-flush">
                                                @foreach($meetings->take(10) as $meeting)
                                                    <div class="list-group-item px-0">
                                                        <div class="d-flex justify-content-between">
                                                            <div>
                                                                <div class="fw-semibold">{{ $meeting->title ?: 'Meeting' }}</div>
                                                                <div class="text-muted small">
                                                                    {{ $meeting->status ? ucfirst(str_replace('_', ' ', $meeting->status)) : '—' }}
                                                                </div>
                                                            </div>
                                                            <div class="text-muted small">
                                                                {{ ($meeting->start_time ?? $meeting->meeting_date)?->format('M d, Y g:i A') ?? '—' }}
                                                            </div>
                                                        </div>
                                                        @if(Route::has('meetings.show'))
                                                            <a href="{{ route('meetings.show', $meeting) }}" class="small">View details</a>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="intelligence-tab" role="tabpanel">
                        <div class="timeline-section mb-3">
                            <div class="text-muted small">HubSpot does not have enrichment data for this record, yet.</div>
                        </div>
                        <div class="timeline-section">
                            <div class="row g-3 text-muted small">
                                <div class="col-4">
                                    <div class="text-uppercase text-muted small">Lifecycle stage</div>
                                    <div>{{ $contact->lifecycle_stage ?? 'Lead' }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-uppercase text-muted small">Related company</div>
                                    <div>{{ $crmCompanyName ?? '—' }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-uppercase text-muted small">Employment role</div>
                                    <div>{{ $contact->job_title ?? '—' }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-uppercase text-muted small">City</div>
                                    <div>{{ $contact->city ?? '—' }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-uppercase text-muted small">State</div>
                                    <div>{{ $contact->state ?? '—' }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-uppercase text-muted small">Region</div>
                                    <div>{{ $contact->region ?? '—' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="right-sidebar">
                <div class="sidebar-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="sidebar-card-title mb-0">
                            Companies <span class="sidebar-badge">{{ $companies->count() }}</span>
                        </h6>
                        <a href="{{ route('crm.hubspot.companies.create') }}" class="text-muted small text-decoration-none">Add</a>
                    </div>
                    @if($companies->isEmpty())
                        <div class="empty-state">
                            <div class="empty-state-text">See the businesses or organizations associated with this record.</div>
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach($companies as $company)
                                <div class="list-group-item px-0">{{ $company }}</div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="sidebar-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="sidebar-card-title mb-0">
                            Deals <span class="sidebar-badge">{{ $deals->count() }}</span>
                        </h6>
                        <a href="{{ route('crm.hubspot.deals.create') }}" class="text-muted small text-decoration-none">Add</a>
                    </div>
                    @if($deals->isEmpty())
                        <div class="empty-state">
                            <div class="empty-state-text">Track the revenue opportunities associated with this record.</div>
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach($deals->take(5) as $deal)
                                <div class="list-group-item px-0">
                                    <a href="{{ route('crm.hubspot.deals.show', $deal) }}">{{ $deal->name }}</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="sidebar-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="sidebar-card-title mb-0">
                            Tickets <span class="sidebar-badge">{{ $tickets->count() }}</span>
                        </h6>
                        <a href="{{ route('crm.hubspot.tickets.create') }}" class="text-muted small text-decoration-none">Add</a>
                    </div>
                    @if($tickets->isEmpty())
                        <div class="empty-state">
                            <div class="empty-state-text">Track support issues associated with this record.</div>
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach($tickets->take(5) as $ticket)
                                <div class="list-group-item px-0">
                                    <a href="{{ route('crm.hubspot.tickets.show', $ticket) }}">{{ $ticket->name }}</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="sidebar-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="sidebar-card-title mb-0">
                            Emails <span class="sidebar-badge">{{ $threads->count() }}</span>
                        </h6>
                        @can('create crm mail')
                            <button type="button" class="text-muted small text-decoration-none btn btn-link p-0" data-bs-toggle="modal" data-bs-target="#activityModal" data-activity-type="email">Add</button>
                        @endcan
                    </div>
                    @if($threads->isEmpty())
                        <div class="empty-state">
                            <div class="empty-state-text">See the email threads associated with this record.</div>
                        </div>
                    @else
                        <div class="list-group list-group-flush">
                            @foreach($threads->take(5) as $thread)
                                <div class="list-group-item px-0">
                                    <a href="{{ route('crm.hubspot.mail.show', $thread) }}">{{ $thread->subject ?? 'Email thread' }}</a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade" id="activityModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" data-activity-modal-title>Create record</h5>
                        <div class="text-muted small" data-activity-modal-subtitle>Log an activity for this contact.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    @can('create crm notes')
                        <form class="js-activity-form d-none" data-activity-form="note" method="post" action="{{ route('crm.hubspot.notes.store') }}">
                            @csrf
                            <input type="hidden" name="company_id" value="{{ $contactCompanyId }}">
                            <input type="hidden" name="department_id" value="{{ $contactDepartmentId }}">
                            <input type="hidden" name="contact_id" value="{{ $contact->id }}">
                            <div class="alert alert-danger d-none" data-form-error></div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Contact</label>
                                    <input type="text" class="form-control" value="{{ $contactDisplay }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Company</label>
                                    <input type="text" class="form-control" value="{{ $contactCompanyLabel }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Department</label>
                                    <input type="text" class="form-control" value="{{ $contactDepartmentName }}" readonly>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control" required>
                                <div class="invalid-feedback" data-error-for="title"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="4"></textarea>
                                <div class="invalid-feedback" data-error-for="description"></div>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary" data-submit-button>Save Note</button>
                            </div>
                        </form>
                    @endcan

                    @can('create crm mail')
                        <form class="js-activity-form d-none" data-activity-form="email" method="post" action="{{ route('crm.hubspot.mail.store') }}">
                            @csrf
                            <input type="hidden" name="company_id" value="{{ $contactCompanyId }}">
                            <input type="hidden" name="department_id" value="{{ $contactDepartmentId }}" id="email_department_id">
                            <input type="hidden" name="contact_id" value="{{ $contact->id }}">
                            <div class="alert alert-danger d-none" data-form-error></div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Contact</label>
                                    <input type="text" class="form-control" value="{{ $contactDisplay }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Company</label>
                                    <input type="text" class="form-control" value="{{ $contactCompanyLabel }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Department</label>
                                    <input type="text" class="form-control" value="{{ $contactDepartmentName }}" readonly>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Owner</label>
                                    <select name="owner_id" class="form-select" id="email_owner_id"
                                        data-owners='@json($ownersByDepartment)'
                                        data-selected-owner=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach(($ownersByDepartment[$contactDepartmentId] ?? collect()) as $owner)
                                                <option value="{{ $owner['id'] }}">{{ $owner['name'] }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="text-muted" id="email_owner_help">Select a department first to see available owners</small>
                                    <div class="invalid-feedback" data-error-for="owner_id"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Subject</label>
                                    <input type="text" name="subject" class="form-control">
                                    <div class="invalid-feedback" data-error-for="subject"></div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label">Thread Key</label>
                                    <input type="text" name="thread_key" class="form-control">
                                    <div class="invalid-feedback" data-error-for="thread_key"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last Message At</label>
                                    <input type="datetime-local" name="last_message_at" class="form-control">
                                    <div class="invalid-feedback" data-error-for="last_message_at"></div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label">CRM Company</label>
                                    <select name="crm_company_id" class="form-select" id="email_crm_company_id"
                                        data-items='@json($crmCompaniesByDepartment)'
                                        data-selected-id=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach($departmentCrmCompanies as $crmCompany)
                                                <option value="{{ $crmCompany->id }}">{{ $crmCompany->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div class="invalid-feedback" data-error-for="crm_company_id"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Deal</label>
                                    <select name="deal_id" class="form-select" id="email_deal_id"
                                        data-items='@json($dealsByDepartment)'
                                        data-selected-id=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach($departmentDeals as $deal)
                                                <option value="{{ $deal->id }}">{{ $deal->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div class="invalid-feedback" data-error-for="deal_id"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Ticket</label>
                                    <select name="ticket_id" class="form-select" id="email_ticket_id"
                                        data-items='@json($ticketsByDepartment)'
                                        data-selected-id=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach($departmentTickets as $ticket)
                                                <option value="{{ $ticket->id }}">{{ $ticket->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div class="invalid-feedback" data-error-for="ticket_id"></div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary" data-submit-button>Save Email</button>
                            </div>
                        </form>
                    @endcan

                    @can('create crm calls')
                        <form class="js-activity-form d-none" data-activity-form="call" method="post" action="{{ route('crm.hubspot.calls.store') }}">
                            @csrf
                            <input type="hidden" name="company_id" value="{{ $contactCompanyId }}">
                            <input type="hidden" name="department_id" value="{{ $contactDepartmentId }}" id="call_department_id">
                            <input type="hidden" name="contact_id" value="{{ $contact->id }}">
                            <div class="alert alert-danger d-none" data-form-error></div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Contact</label>
                                    <input type="text" class="form-control" value="{{ $contactDisplay }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Company</label>
                                    <input type="text" class="form-control" value="{{ $contactCompanyLabel }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Department</label>
                                    <input type="text" class="form-control" value="{{ $contactDepartmentName }}" readonly>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Owner</label>
                                    <select name="owner_id" class="form-select" id="call_owner_id"
                                        data-owners='@json($ownersByDepartment)'
                                        data-selected-owner=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach(($ownersByDepartment[$contactDepartmentId] ?? collect()) as $owner)
                                                <option value="{{ $owner['id'] }}">{{ $owner['name'] }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="text-muted" id="call_owner_help">Select a department first to see available owners</small>
                                    <div class="invalid-feedback" data-error-for="owner_id"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Subject</label>
                                    <input type="text" name="subject" class="form-control">
                                    <div class="invalid-feedback" data-error-for="subject"></div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label">Started At</label>
                                    <input type="datetime-local" name="started_at" class="form-control">
                                    <div class="invalid-feedback" data-error-for="started_at"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Duration (seconds) <span class="text-danger">*</span></label>
                                    <input type="number" name="duration_seconds" class="form-control" min="0" value="0" required>
                                    <div class="invalid-feedback" data-error-for="duration_seconds"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Direction</label>
                                    <select name="direction" class="form-select">
                                        <option value="">Select</option>
                                        @foreach($directions as $direction)
                                            <option value="{{ $direction }}">{{ ucfirst(str_replace('_', ' ', $direction)) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-for="direction"></div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label">Outcome</label>
                                    <select name="outcome" class="form-select">
                                        <option value="">Select</option>
                                        @foreach($outcomes as $outcome)
                                            <option value="{{ $outcome }}">{{ ucfirst(str_replace('_', ' ', $outcome)) }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-for="outcome"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">CRM Company</label>
                                    <select name="crm_company_id" class="form-select" id="call_crm_company_id"
                                        data-items='@json($crmCompaniesByDepartment)'
                                        data-selected-id=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach($departmentCrmCompanies as $crmCompany)
                                                <option value="{{ $crmCompany->id }}">{{ $crmCompany->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div class="invalid-feedback" data-error-for="crm_company_id"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Deal</label>
                                    <select name="deal_id" class="form-select" id="call_deal_id"
                                        data-items='@json($dealsByDepartment)'
                                        data-selected-id=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach($departmentDeals as $deal)
                                                <option value="{{ $deal->id }}">{{ $deal->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div class="invalid-feedback" data-error-for="deal_id"></div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label">Ticket</label>
                                    <select name="ticket_id" class="form-select" id="call_ticket_id"
                                        data-items='@json($ticketsByDepartment)'
                                        data-selected-id=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach($departmentTickets as $ticket)
                                                <option value="{{ $ticket->id }}">{{ $ticket->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <div class="invalid-feedback" data-error-for="ticket_id"></div>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="3"></textarea>
                                    <div class="invalid-feedback" data-error-for="notes"></div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-4">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary" data-submit-button>Save Call</button>
                            </div>
                        </form>
                    @endcan

                    @can('create crm tasks')
                        <form class="js-activity-form d-none" data-activity-form="task" method="post" action="{{ route('crm.hubspot.tasks.store') }}">
                            @csrf
                            <input type="hidden" name="company_id" value="{{ $contactCompanyId }}">
                            <input type="hidden" name="department_id" value="{{ $contactDepartmentId }}" id="task_department_id">
                            <input type="hidden" name="related_type" value="crm_contact">
                            <input type="hidden" name="related_id" value="{{ $contact->id }}">
                            <div class="alert alert-danger d-none" data-form-error></div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label">Contact</label>
                                    <input type="text" class="form-control" value="{{ $contactDisplay }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Company</label>
                                    <input type="text" class="form-control" value="{{ $contactCompanyLabel }}" readonly>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Department</label>
                                    <input type="text" class="form-control" value="{{ $contactDepartmentName }}" readonly>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Assigned To</label>
                                    <select name="assigned_to" class="form-select" id="task_assigned_to"
                                        data-assignees='@json($assigneesByDepartment)'
                                        data-selected-assignee=""
                                        {{ $contactDepartmentId ? '' : 'disabled' }}>
                                        <option value="">Select</option>
                                        @if($contactDepartmentId)
                                            @foreach($departmentAssignees as $assignee)
                                                <option value="{{ $assignee->id }}">{{ $assignee->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    <small class="text-muted">Assignees are limited to this contact's department.</small>
                                    <div class="invalid-feedback" data-error-for="assigned_to"></div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Title <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control" required>
                                    <div class="invalid-feedback" data-error-for="title"></div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="">Select</option>
                                        @foreach($statuses as $status)
                                            <option value="{{ $status->internal_name }}">{{ $status->label }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-for="status"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Priority</label>
                                    <select name="priority" class="form-select">
                                        <option value="">Select</option>
                                        @foreach($priorities as $priority)
                                            <option value="{{ $priority->internal_name }}">{{ $priority->label }}</option>
                                        @endforeach
                                    </select>
                                    <div class="invalid-feedback" data-error-for="priority"></div>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Due At</label>
                                    <input type="datetime-local" name="due_at" class="form-control">
                                    <div class="invalid-feedback" data-error-for="due_at"></div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label">Related Type</label>
                                    <select class="form-select" disabled>
                                        <option value="crm_contact" selected>Contact</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Related Record</label>
                                    <input type="text" class="form-control" value="{{ $contactDisplay }}" readonly>
                                </div>
                            </div>
                            <div class="mb-3 mt-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="3"></textarea>
                                <div class="invalid-feedback" data-error-for="description"></div>
                            </div>
                            <div class="d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary" data-submit-button>Save Task</button>
                            </div>
                        </form>
                    @endcan

                    @if($hasMeetingCreate)
                        @can('create meetings')
                            <form class="js-activity-form d-none" data-activity-form="meeting" method="post" action="{{ route('meetings.store') }}">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $currentUser?->id }}">
                                <div class="alert alert-danger d-none" data-form-error></div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Contact</label>
                                        <input type="text" class="form-control" value="{{ $contactDisplay }}" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Company</label>
                                        <input type="text" class="form-control" value="{{ $contactCompanyLabel }}" readonly>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Department</label>
                                        <input type="text" class="form-control" value="{{ $contactDepartmentName }}" readonly>
                                        <input type="hidden" name="department_id" value="{{ $contactDepartmentId }}">
                                    </div>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-8">
                                        <label class="form-label">Title <span class="text-danger">*</span></label>
                                        <input type="text" name="title" class="form-control" required>
                                        <div class="invalid-feedback" data-error-for="title"></div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Type <span class="text-danger">*</span></label>
                                        <select name="type" class="form-select" required>
                                            @foreach($meetingTypes as $type)
                                                <option value="{{ $type }}">{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" data-error-for="type"></div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-1">
                                    <div class="col-md-6">
                                        <label class="form-label">Start Time <span class="text-danger">*</span></label>
                                        <input type="datetime-local" name="start_time" class="form-control" required>
                                        <div class="invalid-feedback" data-error-for="start_time"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">End Time <span class="text-danger">*</span></label>
                                        <input type="datetime-local" name="end_time" class="form-control" required>
                                        <div class="invalid-feedback" data-error-for="end_time"></div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-1">
                                    <div class="col-md-6">
                                        <label class="form-label">Status <span class="text-danger">*</span></label>
                                        <select name="status" class="form-select" required>
                                            @foreach($meetingStatuses as $status)
                                                <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" data-error-for="status"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Meeting Date</label>
                                        <input type="date" name="meeting_date" class="form-control">
                                        <div class="invalid-feedback" data-error-for="meeting_date"></div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-1">
                                    <div class="col-md-6">
                                        <label class="form-label">Location</label>
                                        <input type="text" name="location" class="form-control">
                                        <div class="invalid-feedback" data-error-for="location"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Client</label>
                                        @if($contactClientId)
                                            <input type="hidden" name="client_id" value="{{ $contactClientId }}">
                                            <input type="text" class="form-control" value="{{ $contact->client?->full_name ?? 'Client' }}" readonly>
                                        @else
                                            <select name="client_id" class="form-select">
                                                <option value="">Select</option>
                                                @foreach($meetingClients as $client)
                                                    <option value="{{ $client->id }}">{{ $client->full_name }}</option>
                                                @endforeach
                                            </select>
                                        @endif
                                        <div class="invalid-feedback" data-error-for="client_id"></div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-1">
                                    <div class="col-md-6">
                                        <label class="form-label">Assigned Users <span class="text-danger">*</span></label>
                                        <select name="user_ids[]" class="form-select" multiple required>
                                            @foreach($meetingUsers as $user)
                                                <option value="{{ $user->id }}" {{ $currentUser && $currentUser->id === $user->id ? 'selected' : '' }}>
                                                    {{ $user->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback" data-error-for="user_ids"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="2"></textarea>
                                        <div class="invalid-feedback" data-error-for="description"></div>
                                    </div>
                                </div>
                                <div class="row g-3 mt-1">
                                    <div class="col-md-6">
                                        <label class="form-label">Agenda</label>
                                        <textarea name="agenda" class="form-control" rows="2"></textarea>
                                        <div class="invalid-feedback" data-error-for="agenda"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Minutes of Meeting</label>
                                        <textarea name="minutes_of_meeting" class="form-control" rows="2"></textarea>
                                        <div class="invalid-feedback" data-error-for="minutes_of_meeting"></div>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-end gap-2 mt-4">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary" data-submit-button>Save Meeting</button>
                                </div>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@include('crm.hubspot._dependent_selects_script')
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalEl = document.getElementById('activityModal');
            if (!modalEl) {
                return;
            }

            const activitiesUrl = document.querySelector('[data-activities-url]')?.getAttribute('data-activities-url');
            const modalTitle = modalEl.querySelector('[data-activity-modal-title]');
            const modalSubtitle = modalEl.querySelector('[data-activity-modal-subtitle]');
            const forms = Array.from(modalEl.querySelectorAll('.js-activity-form'));
            const formMap = new Map(forms.map((form) => [form.dataset.activityForm, form]));
            const typeMeta = {
                note: {
                    title: 'Create note',
                    subtitle: 'Capture details to keep the record updated.'
                },
                email: {
                    title: 'Log email',
                    subtitle: 'Track email activity for this contact.'
                },
                call: {
                    title: 'Log call',
                    subtitle: 'Record details of the call.'
                },
                task: {
                    title: 'Create task',
                    subtitle: 'Add a follow-up task for this contact.'
                },
                meeting: {
                    title: 'Create meeting',
                    subtitle: 'Schedule a meeting linked to this contact.'
                }
            };

            const resetFormState = (form) => {
                form.querySelectorAll('.is-invalid').forEach((field) => field.classList.remove('is-invalid'));
                form.querySelectorAll('[data-error-for]').forEach((el) => {
                    el.textContent = '';
                });
                const errorBox = form.querySelector('[data-form-error]');
                if (errorBox) {
                    errorBox.textContent = '';
                    errorBox.classList.add('d-none');
                }
            };

            const showForm = (type) => {
                forms.forEach((form) => form.classList.add('d-none'));
                const form = formMap.get(type);
                if (!form) {
                    return;
                }
                form.classList.remove('d-none');
                resetFormState(form);
                const meta = typeMeta[type] || { title: 'Create record', subtitle: '' };
                modalTitle.textContent = meta.title;
                modalSubtitle.textContent = meta.subtitle;
            };

            modalEl.addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                const type = trigger?.getAttribute('data-activity-type');
                if (type) {
                    showForm(type);
                }
            });

            const setupDependentSelect = (parentSelector, childSelector, itemsByParent, placeholder, helpSelector, selectedId) => {
                if (typeof window.hubspotSetupDependentSelect !== 'function') {
                    return;
                }
                window.hubspotSetupDependentSelect({
                    parentSelector,
                    childSelector,
                    itemsByParent,
                    placeholder,
                    helpSelector,
                    selectedId,
                });
            };

            setupDependentSelect(
                '#email_department_id',
                '#email_owner_id',
                $('#email_owner_id').data('owners') || {},
                'Select',
                '#email_owner_help',
                $('#email_owner_id').data('selected-owner') || ''
            );
            setupDependentSelect(
                '#call_department_id',
                '#call_owner_id',
                $('#call_owner_id').data('owners') || {},
                'Select',
                '#call_owner_help',
                $('#call_owner_id').data('selected-owner') || ''
            );
            setupDependentSelect(
                '#email_department_id',
                '#email_crm_company_id',
                $('#email_crm_company_id').data('items') || {},
                'Select',
                null,
                $('#email_crm_company_id').data('selected-id') || ''
            );
            setupDependentSelect(
                '#email_department_id',
                '#email_deal_id',
                $('#email_deal_id').data('items') || {},
                'Select',
                null,
                $('#email_deal_id').data('selected-id') || ''
            );
            setupDependentSelect(
                '#email_department_id',
                '#email_ticket_id',
                $('#email_ticket_id').data('items') || {},
                'Select',
                null,
                $('#email_ticket_id').data('selected-id') || ''
            );
            setupDependentSelect(
                '#call_department_id',
                '#call_crm_company_id',
                $('#call_crm_company_id').data('items') || {},
                'Select',
                null,
                $('#call_crm_company_id').data('selected-id') || ''
            );
            setupDependentSelect(
                '#call_department_id',
                '#call_deal_id',
                $('#call_deal_id').data('items') || {},
                'Select',
                null,
                $('#call_deal_id').data('selected-id') || ''
            );
            setupDependentSelect(
                '#call_department_id',
                '#call_ticket_id',
                $('#call_ticket_id').data('items') || {},
                'Select',
                null,
                $('#call_ticket_id').data('selected-id') || ''
            );
            setupDependentSelect(
                '#task_department_id',
                '#task_assigned_to',
                $('#task_assigned_to').data('assignees') || {},
                'Select',
                null,
                $('#task_assigned_to').data('selected-assignee') || ''
            );

            const renderActivityItem = (activity, includeMeta) => {
                const summary = activity.summary ? `<div class="text-muted small">${activity.summary}</div>` : '';
                const meta = includeMeta && activity.meta ? `<div class="text-muted small">Owner: ${activity.meta}</div>` : '';
                const route = activity.route ? `<a href="${activity.route}" class="small">View details</a>` : '';
                return `
                    <div class="list-group-item px-0">
                        <div class="d-flex justify-content-between">
                            <div>
                                <div class="fw-semibold">${activity.title}</div>
                                <div class="text-muted small text-capitalize">${activity.type}</div>
                                ${summary}
                                ${meta}
                            </div>
                            <div class="text-muted small">${activity.date_label || '—'}</div>
                        </div>
                        ${route}
                    </div>
                `;
            };

            const renderActivitySection = (wrapper, items, includeMeta, limit) => {
                if (!wrapper) {
                    return;
                }
                if (!items.length) {
                    wrapper.innerHTML = '<div class="text-muted small" data-activity-empty>No activities match the current filters.</div>';
                    return;
                }
                const visibleItems = limit ? items.slice(0, limit) : items;
                wrapper.innerHTML = `
                    <div class="list-group list-group-flush">
                        ${visibleItems.map((activity) => renderActivityItem(activity, includeMeta)).join('')}
                    </div>
                `;
            };

            const refreshActivities = async () => {
                if (!activitiesUrl) {
                    console.warn('Activities URL not found');
                    return;
                }
                try {
                    const response = await fetch(activitiesUrl, {
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    if (!response.ok) {
                        console.error('Failed to fetch activities:', response.status);
                        return;
                    }
                    const payload = await response.json();
                    const items = payload.activityFeed || [];
                    renderActivitySection(document.querySelector('[data-activity-list="recent"]'), items, false, 5);
                    renderActivitySection(document.querySelector('[data-activity-list="feed"]'), items, true, 20);
                    document.querySelectorAll('[data-activity-count]').forEach((badge) => {
                        badge.textContent = `Activity (${payload.count ?? items.length})`;
                    });
                    updateRecordLists(payload.records || {});
                } catch (error) {
                    console.error('Error refreshing activities:', error);
                }
            };

            const updateRecordLists = (records) => {
                const listKeys = ['notes', 'emails', 'calls', 'tasks', 'meetings'];
                listKeys.forEach((key) => {
                    const wrapper = document.querySelector(`[data-record-list="${key}"]`);
                    if (!wrapper) {
                        return;
                    }
                    const items = records[key] || [];
                    if (!items.length) {
                        const emptyText = wrapper.getAttribute('data-empty-text') || 'No records found.';
                        wrapper.innerHTML = `<div class="text-muted small">${emptyText}</div>`;
                        return;
                    }
                    wrapper.innerHTML = `
                        <div class="list-group list-group-flush">
                            ${items.map((item) => `
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <div class="fw-semibold">${item.title}</div>
                                            <div class="text-muted small">${item.subtitle ?? '—'}</div>
                                        </div>
                                        <div class="text-muted small">${item.date_label ?? '—'}</div>
                                    </div>
                                    ${item.route ? `<a href="${item.route}" class="small">View details</a>` : ''}
                                </div>
                            `).join('')}
                        </div>
                    `;
                });
            };

            const showFormErrors = (form, errors) => {
                Object.entries(errors).forEach(([field, messages]) => {
                    const normalizedField = field.replace(/\.\d+$/, '');
                    const fieldElement = form.querySelector(`[name="${normalizedField}"]`)
                        || form.querySelector(`[name="${normalizedField}[]"]`);
                    if (fieldElement) {
                        fieldElement.classList.add('is-invalid');
                    }
                    const feedback = form.querySelector(`[data-error-for="${normalizedField}"]`);
                    if (feedback) {
                        feedback.textContent = messages[0];
                    }
                });
            };

            const setLoading = (button, isLoading) => {
                if (!button) {
                    return;
                }
                if (isLoading) {
                    button.dataset.originalText = button.textContent;
                    button.textContent = 'Saving...';
                    button.disabled = true;
                    return;
                }
                button.textContent = button.dataset.originalText || button.textContent;
                button.disabled = false;
            };

            const submitForm = async (form) => {
                resetFormState(form);
                const submitButton = form.querySelector('[data-submit-button]');
                setLoading(submitButton, true);
                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: new FormData(form)
                    });

                    if (!response.ok) {
                        if (response.status === 422) {
                            const payload = await response.json();
                            showFormErrors(form, payload.errors || {});
                        } else {
                            const errorBox = form.querySelector('[data-form-error]');
                            if (errorBox) {
                                errorBox.textContent = 'Something went wrong while saving. Please try again.';
                                errorBox.classList.remove('d-none');
                            }
                        }
                        return;
                    }

                    const payload = await response.json();
                    await refreshActivities();
                    form.reset();
                    const modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                } catch (error) {
                    const errorBox = form.querySelector('[data-form-error]');
                    if (errorBox) {
                        errorBox.textContent = 'Unable to save right now. Please try again.';
                        errorBox.classList.remove('d-none');
                    }
                } finally {
                    setLoading(submitButton, false);
                }
            };

            forms.forEach((form) => {
                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    submitForm(form);
                });
            });
        });
    </script>
@endpush

