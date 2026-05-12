@extends('layouts.master')

@section('title', 'CRM Dashboard')

@section('content')
    <!-- Header Section -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="card-title mb-1">CRM Dashboard</h4>
                            {{-- <p class="text-muted mb-0">Overview of your customer relationship management system</p> --}}
                        </div>
                        {{-- <div class="d-flex gap-2">
                            <a href="{{ route('crm.companies.create') }}" class="btn-primary btn">
                                <i class="mdi mdi-plus me-2"></i> Add Company
                            </a>
                            <a href="{{ route('crm.clients.create') }}" class="btn-success btn">
                                <i class="mdi mdi-plus me-2"></i> Add Client
                            </a>
                        </div> --}}
                    </div>

                    <!-- Statistics Cards -->
                    <div class="row g-3 mb-4 dashBoard-overview">
                        <div class="col-12 col-sm-6 col-lg-6">
                            <div class="card bg-success text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Clients</h6>
                                            <h3 class="mb-0 text-white">{{ $stats['total_clients'] }}</h3>
                                        </div>
                                        <i class="mdi mdi-account-group fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- <div class="col-12 col-sm-6 col-lg-6">
                            <div class="card bg-info text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Leads</h6>
                                            <h3 class="mb-0 text-white">{{ $stats['total_leads'] }}</h3>
                                        </div>
                                        <i class="mdi mdi-target fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div> --}}
                        <div class="col-12 col-sm-6 col-lg-6">
                            <div class="card bg-warning text-white border-0 h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="card-title mb-1 text-white">Total Meetings</h6>
                                            <h3 class="mb-0 text-white">{{ $stats['total_meetings'] }}</h3>
                                        </div>
                                        <i class="mdi mdi-calendar-multiple fs-1 opacity-75 text-white"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="card border-0 mb-4 dashBoard-quickActions">
                        <div class="card-body">
                            <h6 class="card-title mb-3">
                                <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                Quick Actions
                            </h6>
                            <div class="row g-3">
                                <div class="col-12 col-sm-4 col-md-3 col-lg-4 col-xl-3 ">
                                    <a href="{{ route('crm.clients.create') }}" class="btn btn-outline-success w-100">
                                        <i class="mdi mdi-account-plus me-2"></i> Add Client
                                    </a>
                                </div>
                                <!-- <div class="col-12 col-sm-4 col-md-3 col-lg-4 col-xl-3 ">
                                    <a href="{{ route('crm.leads.create') }}" class="btn btn-outline-info w-100">
                                        <i class="mdi mdi-target me-2"></i> Add Lead
                                    </a>
                                </div> -->
                                <div class="col-12 col-sm-4 col-md-3 col-lg-4 col-xl-3 ">
                                    <a href="{{ route('crm.meetings.create') }}" class="btn btn-outline-warning w-100">
                                        <i class="mdi mdi-calendar-plus me-2"></i> Schedule Meeting
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="row g-4">
                        <!-- Recent Clients -->
                        <div class="col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom">
                                    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                        <h6 class="card-title mb-0">
                                            <i class="mdi mdi-account-group me-2 text-success"></i>
                                            Recent Clients
                                        </h6>
                                        <a href="{{ route('crm.clients.index') }}" class="btn btn-outline-success btn">
                                            <i class="mdi mdi-view-list me-1"></i> View All
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Client Name</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($recentClients as $client)
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <i class="mdi mdi-account me-2 text-success"></i>
                                                                <div>
                                                                    <h6 class="mb-0">
                                                                        <a href="{{ route('crm.clients.show', $client) }}"
                                                                            class="text-decoration-none">
                                                                            {{ $client->full_name }}
                                                                        </a>
                                                                    </h6>
                                                                    <small class="text-muted">{{ $client->email }}</small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            @if ($client->status == 'active')
                                                                <span class="badge bg-success">
                                                                    <i class="mdi mdi-check-circle me-1"></i>Active
                                                                </span>
                                                            @else
                                                                <span class="badge bg-secondary">
                                                                    <i class="mdi mdi-close-circle me-1"></i>Inactive
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="2" class="text-center py-4">
                                                            <div class="text-muted">
                                                                <i class="mdi mdi-account-off fs-1 mb-3"></i>
                                                                <h6>No clients found</h6>
                                                                <p class="mb-0">Create your first client to get started.
                                                                </p>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Recent Meetings -->
                        <div class="col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom">
                                    <div class="d-flex justify-content-between align-items-center  gap-2 flex-wrap">
                                        <h6 class="card-title mb-0">
                                            <i class="mdi mdi-calendar-multiple me-2 text-warning"></i>
                                            Recent Meetings
                                        </h6>
                                        <a href="{{ route('crm.meetings.index') }}"
                                            class="btn btn-outline-warning btn">
                                            <i class="mdi mdi-view-list me-1"></i> View All
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Meeting Title</th>
                                                    <th>Date</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($recentMeetings as $meeting)
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <i class="mdi mdi-calendar me-2 text-warning"></i>
                                                                <div>
                                                                    <h6 class="mb-0">
                                                                        <a href="{{ route('crm.meetings.show', $meeting) }}"
                                                                            class="text-decoration-none">
                                                                            {{ $meeting->title }}
                                                                        </a>
                                                                    </h6>
                                                                    <small
                                                                        class="text-muted">{{ $meeting->client->full_name ?? 'N/A' }}</small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <small class="text-muted">
                                                                <i class="mdi mdi-calendar-clock me-1"></i>
                                                                {{ $meeting->formatted_start_time ?? 'No date set' }}
                                                            </small>
                                                        </td>
                                                        <td>
                                                            @if ($meeting->status == 'scheduled')
                                                                <span class="badge bg-info">
                                                                    <i class="mdi mdi-clock me-1"></i>Scheduled
                                                                </span>
                                                            @elseif($meeting->status == 'completed')
                                                                <span class="badge bg-success">
                                                                    <i class="mdi mdi-check-circle me-1"></i>Completed
                                                                </span>
                                                            @elseif($meeting->status == 'rescheduled')
                                                                <span class="badge bg-warning">
                                                                    <i class="mdi mdi-calendar-refresh me-1"></i>Rescheduled
                                                                </span>
                                                            @elseif($meeting->status == 'cancelled')
                                                                <span class="badge bg-danger">
                                                                    <i class="mdi mdi-close-circle me-1"></i>Cancelled
                                                                </span>
                                                            @else
                                                                <span class="badge bg-secondary">
                                                                    <i class="mdi mdi-help-circle me-1"></i>{{ ucfirst($meeting->status) }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="3" class="text-center py-4">
                                                            <div class="text-muted">
                                                                <i class="mdi mdi-calendar-off fs-1 mb-3"></i>
                                                                <h6>No meetings found</h6>
                                                                <p class="mb-0">Schedule your first meeting to get
                                                                    started.</p>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Additional Stats -->
                    <div class="row g-4 mt-2">
                        <!-- Recent Leads -->
                        {{-- <div class="col-xl-6">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-header bg-white border-bottom">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="card-title mb-0">
                                            <i class="mdi mdi-target me-2 text-info"></i>
                                            Recent Leads
                                        </h6>
                                        <a href="{{ route('crm.leads.index') }}" class="btn btn-outline-info btn">
                                            <i class="mdi mdi-view-list me-1"></i> View All
                                        </a>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Client Name</th>
                                                    <th>Source</th>
                                                    <th>Status</th>
                                                    <th>Created</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($recentLeads as $lead)
                                                    <tr>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <i class="mdi mdi-target me-2 text-info"></i>
                                                                <div>
                                                                    <h6 class="mb-0">
                                                                        <a href="{{ route('crm.leads.show', $lead) }}"
                                                                            class="text-decoration-none">
                                                                            {{ $lead->client->display_name ?? 'Unknown Client' }}
                                                                        </a>
                                                                    </h6>
                                                                    <small class="text-muted">{{ $lead->client->email ?? 'No email' }}</small>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="badge bg-secondary">{{ $lead->source->name ?? 'N/A' }}</span>
                                                        </td>
                                                        <td>
                                                            @if($lead->status == 'new')
                                                                <span class="badge bg-primary">
                                                                    <i class="mdi mdi-new-box me-1"></i>{{ ucfirst($lead->status) }}
                                                                </span>
                                                            @elseif($lead->status == 'qualified')
                                                                <span class="badge bg-info">
                                                                    <i class="mdi mdi-check-circle me-1"></i>{{ ucfirst($lead->status) }}
                                                                </span>
                                                            @elseif($lead->status == 'contacted')
                                                                <span class="badge bg-warning text-dark">
                                                                    <i class="mdi mdi-phone me-1"></i>{{ ucfirst($lead->status) }}
                                                                </span>
                                                            @elseif($lead->status == 'won')
                                                                <span class="badge bg-success">
                                                                    <i class="mdi mdi-trophy me-1"></i>{{ ucfirst($lead->status) }}
                                                                </span>
                                                            @elseif($lead->status == 'lost')
                                                                <span class="badge bg-danger">
                                                                    <i class="mdi mdi-close-circle me-1"></i>{{ ucfirst($lead->status) }}
                                                                </span>
                                                            @else
                                                                <span class="badge bg-secondary">
                                                                    <i class="mdi mdi-help-circle me-1"></i>{{ ucfirst($lead->status) }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <small class="text-muted">
                                                                <i class="mdi mdi-calendar me-1"></i>
                                                                {{ $lead->created_at->format('M d, Y') }}
                                                            </small>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="4" class="text-center py-4">
                                                            <div class="text-muted">
                                                                <i class="mdi mdi-target-off fs-1 mb-3"></i>
                                                                <h6>No leads found</h6>
                                                                <p class="mb-0">Create your first lead to get started.
                                                                </p>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div> --}}

                        
                    </div>
@endsection
