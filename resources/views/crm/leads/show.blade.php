@extends('layouts.master')

@section('title', 'Lead Details')

@section('content')
    <div class="content-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Lead Details</h4>
                        <div class="card-tools">
                            <a href="{{ route('crm.leads.edit', $lead) }}" class="btn-warning btn">
                                <i class="mdi mdi-pencil"></i> Edit
                            </a>
                            <a href="{{ route('crm.leads.index') }}" class="btn-secondary btn">
                                <i class="mdi mdi-arrow-left"></i> Back to Leads
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5>Lead Information</h5>
                                <table class="table table-borderless">
                                    <tr>
                                        <td width="150"><strong>Client:</strong></td>
                                        <td>
                                            @if ($lead->client)
                                                <a href="{{ route('crm.clients.show', $lead->client) }}">
                                                    {{ $lead->client->full_name }}
                                                </a>
                                            @else
                                                <span class="text-muted">No client assigned</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Status:</strong></td>
                                        <td>
                                            <span
                                                class="badge badge-{{ $lead->status == 'won' ? 'success' : ($lead->status == 'lost' ? 'danger' : 'info') }}">
                                                {{ ucfirst(str_replace('_', ' ', $lead->status)) }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Source:</strong></td>
                                        <td>
                                            @if ($lead->source)
                                                {{ $lead->source->name }}
                                            @else
                                                <span class="text-muted">No source</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><strong>Created:</strong></td>
                                        <td>{{ $lead->created_at->format('F d, Y \a\t g:i A') }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Updated:</strong></td>
                                        <td>{{ $lead->updated_at->format('F d, Y \a\t g:i A') }}</td>
                                    </tr>
                                </table>

                                @if ($lead->project_summary)
                                    <h5 class="mt-4">Project Summary</h5>
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            {{ $lead->project_summary }}
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h6 class="card-title">Quick Stats</h6>
                                        <div class="row text-center">
                                            <div class="col-6">
                                                <h4 class="text-info">{{ $lead->meeting_count }}</h4>
                                                <small class="text-muted">Meetings</small>
                                            </div>
                                            <div class="col-6">
                                                <h4 class="text-warning">{{ $lead->attachment_count }}</h4>
                                                <small class="text-muted">Attachments</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Meetings Section -->
                        @if ($lead->meetings->count() > 0)
                            <div class="row mt-4">
                                <div class="col-12">
                                    <h5>Related Meetings</h5>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Title</th>
                                                    <th>Type</th>
                                                    <th>Date & Time</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($lead->meetings as $meeting)
                                                    <tr>
                                                        <td>{{ $meeting->title }}</td>
                                                        <td>{{ ucfirst(str_replace('_', ' ', $meeting->type)) }}</td>
                                                        <td>{{ $meeting->formatted_start_time }}</td>
                                                        <td>
                                                            <span
                                                                class="badge badge-{{ $meeting->status == 'completed' ? 'success' : ($meeting->status == 'cancelled' ? 'danger' : ($meeting->status == 'rescheduled' ? 'warning' : 'info')) }}">
                                                                {{ ucfirst(str_replace('_', ' ', $meeting->status)) }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            <a href="{{ route('crm.meetings.show', $meeting) }}"
                                                                class="btn btn-info">
                                                                <i class="mdi mdi-eye"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
