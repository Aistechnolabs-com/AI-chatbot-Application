@extends('layouts.master')

@section('title', 'AI Log Management')

@section('content')

    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">AI Log Management</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-centered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Date & Time</th>
                                    <th>User</th>
                                    <th>Client</th>
                                    <th>Action</th>
                                    <th>Description</th>
                                    <th>IP Address</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td>{{ $log->created_at->setTimezone('Asia/Kolkata')->format('M d, Y h:i A') }}</td>
                                        <td>
                                            @if($log->user)
                                                {{ $log->user->name }} <br>
                                                <small class="text-muted">{{ $log->user->email }}</small>
                                            @else
                                            @endif
                                        </td>
                                        <td>
                                            @if($log->target_model === 'App\Models\Client' && $log->target)
                                                @if($log->client)
                                                <span class="badge bg-primary" title="Client">
                                                    <a href="{{ route('crm.clients.show', $log->client->id) }}"
                                                       target="_blank"
                                                       class="text-white text-decoration-none d-inline-flex align-items-center">
                                                        <i class="mdi mdi-account me-1"></i>
                                                        {{ $log->client->first_name }} {{ $log->client->last_name }}
                                                    </a>
                                                </span>

                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge
                                                    @if($log->action === 'Global AI') bg-primary
                                                    @elseif($log->action === 'Individual AI') bg-info
                                                    @else bg-secondary @endif">
                                                {{ $log->action }}
                                            </span>
                                        </td>
                                        <td>{{ $log->description }}</td>
                                        <td>{{ $log->ip_address }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">No logs found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $logs->withQueryString()->links('pagination::bootstrap-5')}}
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
