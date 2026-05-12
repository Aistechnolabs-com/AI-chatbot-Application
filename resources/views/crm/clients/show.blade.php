@extends('layouts.master')

@section('title', 'Client Details - ' . $client->display_name)

@section('content')
    <div class="row">
        <div class="col-12">
                <div class="row align-items-center">
                    <div class="col-md-6 mb-3">
                        <h3 class="page-title">
                            <span class="page-title-icon bg-gradient-primary text-white me-2">
                                <i class="mdi mdi-account"></i>
                            </span> Client Details
                        </h3>
                    </div>
                    <div class="col-md-6 text-md-end mb-3">
                        @can('edit clients')
                        <a href="{{ route('crm.clients.edit', $client->id) }}" class="btn btn-gradient-warning btn-sm">
                            <i class="mdi mdi-pencil"></i> Edit Client
                        </a>
                        @endcan
                        @can('delete clients')
                        <button type="button" class="btn btn-gradient-danger btn-sm"
                                onclick="confirmDelete({{ $client->id }}, '{{ addslashes($client->display_name) }}')">
                            <i class="mdi mdi-delete"></i> Delete Client
                        </button>
                        @endcan
                    </div>
                </div>
        </div>
    </div>

    <div class="row">
        <!-- Contact Information -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center">
                    <h4 class="card-title">{{ $client->display_name }}</h4>
                    <span class="badge {{ $client->type_badge }} mb-3">
                        {{ ucfirst($client->contact_type) }}
                    </span>

                    <div class="text-left">
                        <hr>
                        <h6 class="text-muted">Contact Information</h6>

                        @if ($client->email)
                            <div class="mb-2">
                                <i class="mdi mdi-email text-primary"></i>
                                <a href="mailto:{{ $client->email }}" class="ml-2">{{ $client->email }}</a>
                            </div>
                        @endif

                        @if ($client->phone)
                            <div class="mb-2">
                                <i class="mdi mdi-phone text-success"></i>
                                <a href="tel:{{ $client->formatted_phone ?? $client->phone }}"
                                    class="ml-2">{{ $client->formatted_phone ?? $client->phone }}</a>
                            </div>
                        @endif

                        {{-- @if ($client->identifier)
                            <div class="mb-2">
                                <i class="mdi mdi-identifier text-info"></i>
                                <span class="ml-2">{{ $client->identifier }}</span>
                            </div>
                        @endif --}}

                        {{-- <div class="mb-2">
                            <i class="mdi mdi-calendar text-warning"></i>
                            <span
                                class="ml-2">{{ $client->chatwoot_created_at ? $client->chatwoot_created_at->format('M d, Y') : 'Unknown' }}</span>
                        </div> --}}
                    </div>
                </div>
            </div>

            <!-- Statistics Card -->
            {{-- <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">Statistics</h6>
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-primary">{{ $client->conversation_count }}</h4>
                            <small class="text-muted">Conversations</small>
                        </div>
                        <div class="col-6">
                            <h4 class="text-success">{{ $client->conversations->sum('messages_count') ?? 0 }}</h4>
                            <small class="text-muted">Messages</small>
                        </div>
                    </div>
                </div>
            </div> --}}

            <!-- AI Settings Card -->
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">
                        <i class="mdi mdi-robot text-primary me-2"></i>
                        AI Assistant Settings
                    </h6>
                    @if($client)
                        <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded mb-3 flex-wrap flex-xl-nowrap">
                            <div>
                                <div class="fw-bold">AI Responses</div>
                                <small class="text-muted">Enable/disable AI assistance for this contact</small>
                                <!-- <div class="mt-1">
                                    <small class="text-info">
                                        <i class="mdi mdi-account-link me-1"></i>
                                        Client: <a href="{{ route('crm.clients.show', $client) }}" class="text-decoration-none">{{ $client->full_name }}</a>
                                    </small>
                                </div> -->
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input ai-toggle-contact-detail"
                                       type="checkbox"
                                       role="switch"
                                       id="aiSwitchContactDetail{{ $client->id }}"
                                       data-client-id="{{ $client->id }}"
                                       style="transform: scale(1.5);"
                                       {{ $client->is_ai_active ? 'checked' : '' }}>
                                <label class="form-check-label ms-2" for="aiSwitchContactDetail{{ $client->id }}">
                                    <span class="badge {{ $client->is_ai_active ? 'bg-success' : 'bg-secondary' }} ai-status-badge">
                                        {{ $client->is_ai_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </label>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded flex-wrap flex-xl-nowrap">
                            <div>
                                <div class="fw-bold">AI Followup</div>
                                <small class="text-muted">Enable/disable automated AI followup for this contact</small>
                                <div class="mt-1">
                                    <small class="text-success">
                                        <i class="mdi mdi-calendar-clock me-1"></i>
                                        Automated followup scheduling
                                    </small>
                                </div>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input ai-followup-toggle-contact-detail"
                                       type="checkbox"
                                       role="switch"
                                       id="aiFollowupSwitchContactDetail{{ $client->id }}"
                                       data-client-id="{{ $client->id }}"
                                       style="transform: scale(1.5);"
                                       {{ $client->ai_followup ? 'checked' : '' }}>
                                <label class="form-check-label ms-2" for="aiFollowupSwitchContactDetail{{ $client->id }}">
                                    <span class="badge {{ $client->ai_followup ? 'bg-success' : 'bg-secondary' }} ai-followup-status-badge">
                                        {{ $client->ai_followup ? 'Active' : 'Inactive' }}
                                    </span>
                                </label>
                            </div>
                        </div>
                    @else
                        {{-- <div class="alert alert-warning d-flex align-items-center">
                            <i class="mdi mdi-alert-outline me-2"></i>
                            <div>
                                <strong>No Client Record Found</strong>
                                <div class="small">This contact is not linked to any client in the CRM. Create a client record to enable AI settings.</div>
                            </div>
                        </div> --}}
                    @endif
                </div>
            </div>

            <!-- Custom Attributes -->
            @if (is_array($client->custom_attributes) && !empty($client->custom_attributes))
                <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="card-title">Custom Attributes</h6>
                        @foreach ($client->custom_attributes as $key => $value)
                            <div class="mb-2">
                                <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong>
                                <span class="text-muted">{{ is_array($value) ? json_encode($value) : $value }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- Conversations -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="card-title mb-0">Conversation History</h6>
                        <!-- @if ($client->conversations->count() > 0)
                            <a href="{{ route('conversations.index', ['search' => $client->email]) }}"
                                class="btn btn-outline-primary">
                                <i class="mdi mdi-open-in-new"></i> View All
                            </a>
                        @endif -->
                    </div>

                    @if ($client->conversations->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Channel Type</th>
                                        <!-- <th>Status</th> -->
                                        <th>Channel Name</th>
                                        <th>Messages</th>
                                        <th>Last Activity</th>
                                         <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($client->conversations->take(10) as $conversation)
                                        <tr>
                                            <td>
                                                <div>
                                                    <h6 class="mb-0">
                                                    <small class="text-muted">{{ $conversation->channel?->type }}</small> </h6>

                                                </div>
                                            </td>
                                            <!-- <td>
                                                <span class="badge {{ $conversation->status_badge }}">
                                                    {{ ucfirst($conversation->status) }}
                                                </span>
                                            </td> -->
                                            <td>
                                                <span class="text-muted">{{ $conversation->channel?->name }}</span>
                                            </td>
                                            <td>
                                                <span class="badge badge-info">{{ $conversation->message_count }}</span>
                                            </td>
                                            <td>
                                                <span class="text-muted">
                                                    {{ $conversation->last_activity_at ? $conversation->last_activity_at->diffForHumans() : '—' }}
                                                </span>
                                            </td>
                                            <td>
                                                <a href="{{ route('conversations.chat', ['conversation_id' => $conversation->id]) }}"
                                                    target="_blank" class="btn btn-outline-info btn-sm" title="View Conversation">
                                                    <i class="mdi mdi-chat"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        @if ($client->conversations->count() > 10)
                            <div class="text-center mt-3">
                                <p class="text-muted">Showing 10 of {{ $client->conversations->count() }} conversations
                                </p>
                                <a href="{{ route('conversations.index', ['search' => $client->email]) }}"
                                    class="btn-outline-primary">View All Conversations</a>
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="mdi mdi-chat-outline mdi-48px text-muted"></i>
                            <h5 class="mt-3 text-muted">No conversations yet</h5>
                            <p class="text-muted">This contact hasn't started any conversations yet.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Additional Attributes -->
            @if (is_array($client->additional_attributes) && !empty($client->additional_attributes))
                <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="card-title">Additional Information</h6>
                        <div class="row">
                            @foreach ($client->additional_attributes as $key => $value)
                                <div class="col-md-6 mb-2">
                                    <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong>
                                    <span class="text-muted">{{ is_array($value) ? json_encode($value) : $value }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Chatwoot Data (if available) -->
            @if ($chatwootData)
                {{-- <div class="card mt-3">
                    <div class="card-body">
                        <h6 class="card-title">Live Chatwoot Data</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Account ID:</strong> {{ $chatwootData['payload']['account_id'] ?? 'N/A' }}
                            </div>
                            <div class="col-md-6">
                                <strong>Contact ID:</strong> {{ $chatwootData['payload']['id'] ?? 'N/A' }}
                            </div>
                        </div>
                    </div>
                </div> --}}
            @endif
        </div>
    </div>


    <style>
        .badge {
            font-size: 0.75rem;
        }

        .card-title {
            color: #333;
            font-weight: 600;
        }

        .text-muted a {
            color: inherit;
            text-decoration: none;
        }

        .text-muted a:hover {
            color: #007bff;
        }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle AI toggle switch in contact details
        const aiToggleContactDetail = document.querySelector('.ai-toggle-contact-detail');

        if (aiToggleContactDetail) {
            aiToggleContactDetail.addEventListener('change', function() {
                const clientId = this.getAttribute('data-client-id');
                const isChecked = this.checked;
                const badge = this.nextElementSibling.querySelector('.ai-status-badge');

                // Disable toggle while processing
                this.disabled = true;

                // Show loading state
                // badge.textContent = 'Updating...';
                // badge.className = 'badge bg-warning ai-status-badge';

                // Send AJAX request
                fetch(`/crm/clients/${clientId}/toggle-ai`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update badge text and style
                        badge.textContent = data.is_ai_active ? 'Active' : 'Inactive';
                        badge.className = `badge ${data.is_ai_active ? 'bg-success' : 'bg-secondary'} ai-status-badge`;

                        // Show success message
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: `AI assistant ${data.is_ai_active ? 'enabled' : 'disabled'} for this contact`,
                                showConfirmButton: false,
                                timer: 2500,
                                toast: true,
                                position: 'top-end'
                            });
                        } else {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: `AI assistant ${data.is_ai_active ? 'enabled' : 'disabled'} successfully!`,
                                showConfirmButton: false,
                                timer: 2500,
                                toast: true,
                                position: 'top-end'
                            });
                        }
                    } else {
                        // Revert toggle state on error
                        this.checked = !isChecked;
                        badge.textContent = !isChecked ? 'Active' : 'Inactive';
                        badge.className = `badge ${!isChecked ? 'bg-success' : 'bg-secondary'} ai-status-badge`;

                        // Show error message
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Failed to update AI status',
                                showConfirmButton: false,
                                timer: 3000,
                                toast: true,
                                position: 'top-end'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Failed to update AI status',
                                showConfirmButton: false,
                                timer: 3000,
                                toast: true,
                                position: 'top-end'
                            });
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);

                    // Revert toggle state on error
                    this.checked = !isChecked;
                    badge.textContent = !isChecked ? 'Active' : 'Inactive';
                    badge.className = `badge ${!isChecked ? 'bg-success' : 'bg-secondary'} ai-status-badge`;

                    // Show error message
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Network error occurred while updating AI status',
                        showConfirmButton: false,
                        timer: 3000,
                        toast: true,
                        position: 'top-end'
                    });
                })
                .finally(() => {
                    // Re-enable toggle
                    this.disabled = false;
                });
            });
        }

        // Handle AI Followup toggle switch in contact details
        const aiFollowupToggleContactDetail = document.querySelector('.ai-followup-toggle-contact-detail');

        if (aiFollowupToggleContactDetail) {
            aiFollowupToggleContactDetail.addEventListener('change', function() {
                const clientId = this.getAttribute('data-client-id');
                const isChecked = this.checked;
                const badge = this.nextElementSibling.querySelector('.ai-followup-status-badge');

                // Disable toggle while processing
                this.disabled = true;

                // Show loading state
                // badge.textContent = 'Updating...';
                // badge.className = 'badge bg-warning ai-followup-status-badge';

                // Send AJAX request
                fetch(`/crm/clients/${clientId}/toggle-ai-followup`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update badge text and style
                        badge.textContent = data.ai_followup ? 'Active' : 'Inactive';
                        badge.className = `badge ${data.ai_followup ? 'bg-success' : 'bg-secondary'} ai-followup-status-badge`;

                        // Show success message
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: `AI Followup ${data.ai_followup ? 'enabled' : 'disabled'} for this contact`,
                                showConfirmButton: false,
                                timer: 2500,
                                toast: true,
                                position: 'top-end'
                            });
                        } else {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: `AI Followup ${data.ai_followup ? 'enabled' : 'disabled'} successfully!`,
                                showConfirmButton: false,
                                timer: 2500,
                                toast: true,
                                position: 'top-end'
                            });
                        }
                    } else {
                        // Revert toggle state on error
                        this.checked = !isChecked;
                        badge.textContent = !isChecked ? 'Active' : 'Inactive';
                        badge.className = `badge ${!isChecked ? 'bg-success' : 'bg-secondary'} ai-followup-status-badge`;

                        // Show error message
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Failed to update AI Followup status',
                                showConfirmButton: false,
                                timer: 3000,
                                toast: true,
                                position: 'top-end'
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'Failed to update AI Followup status',
                                showConfirmButton: false,
                                timer: 3000,
                                toast: true,
                                position: 'top-end'
                            });
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);

                    // Revert toggle state on error
                    this.checked = !isChecked;
                    badge.textContent = !isChecked ? 'Active' : 'Inactive';
                    badge.className = `badge ${!isChecked ? 'bg-success' : 'bg-secondary'} ai-followup-status-badge`;

                    // Show error message
                    Swal.fire({
                        icon: 'error',
                        title: 'Network Error',
                        text: 'Network error occurred while updating AI Followup status',
                        showConfirmButton: false,
                        timer: 3000,
                        toast: true,
                        position: 'top-end'
                    });
                })
                .finally(() => {
                    // Re-enable toggle
                    this.disabled = false;
                });
            });
        }
    });

    // Confirm delete with SweetAlert2 - Same as clients list page
    function confirmDelete(clientId, clientName) {
        console.log('Delete requested for client ID:', clientId, 'Name:', clientName);

        Swal.fire({
            title: 'Delete Client?',
            html: 'Are you sure you want to delete <strong>' + clientName + '</strong>?<br><small class="text-muted">This action cannot be undone.</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="mdi mdi-delete"></i> Yes, Delete',
            cancelButtonText: '<i class="mdi mdi-close"></i> Cancel',
            reverseButtons: true,
            showLoaderOnConfirm: true,
            preConfirm: () => {
                console.log('Sending DELETE request to:', '/crm/clients/' + clientId);

                return fetch('/crm/clients/' + clientId, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    console.log('Response OK:', response.ok);

                    return response.json().then(data => {
                        if (!response.ok) {
                            console.error('Delete failed:', data);
                            // Return the error data so we can handle it
                            return { success: false, message: data.message, hasConversations: response.status === 400 };
                        }
                        return data;
                    });
                })
                .catch(error => {
                    console.error('Delete error:', error);
                    return { success: false, message: error.message };
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            console.log('SweetAlert result:', result);

            if (result.isConfirmed) {
                if (result.value && result.value.success) {
                    // Delete successful
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: result.value.message || 'Client has been deleted successfully.',
                        showConfirmButton: false,
                        timer: 2000,
                        toast: true,
                        position: 'top-end'
                    }).then(() => {
                        console.log('Redirecting to clients list...');
                        window.location.href = '/crm/clients';
                    });
                } else if (result.value && result.value.hasConversations) {
                    // Client has conversations, show archive option
                    Swal.fire({
                        icon: 'warning',
                        title: 'Cannot Delete Client',
                        html: '<p>' + result.value.message + '</p>' +
                              '<div class="text-start mt-3">' +
                              '<p class="text-muted small mb-2"><strong>Archiving will:</strong></p>' +
                              '<ul class="text-muted small mb-0">' +
                              '<li>Set client status to <strong>inactive</strong></li>' +
                              '<li>Disable <strong>AI responses</strong> for this client</li>' +
                              '<li>Disable <strong>AI follow-ups</strong> for this client</li>' +
                              '<li>Keep all conversation history intact</li>' +
                              '</ul>' +
                              '</div>',
                        showCancelButton: true,
                        confirmButtonText: '<i class="mdi mdi-archive"></i> Archive Client',
                        cancelButtonText: '<i class="mdi mdi-close"></i> Cancel',
                        confirmButtonColor: '#ffc107',
                        cancelButtonColor: '#6c757d',
                        reverseButtons: true
                    }).then((archiveResult) => {
                        if (archiveResult.isConfirmed) {
                            archiveClient(clientId, clientName);
                        }
                    });
                } else {
                    // Other error
                    Swal.fire({
                        icon: 'error',
                        title: 'Delete Failed',
                        text: result.value.message || 'Failed to delete client. Please try again.',
                        confirmButtonText: 'OK'
                    });
                }
            }
        });
    }

    // Archive client (set status to inactive)
    function archiveClient(clientId, clientName) {
        console.log('Archive requested for client ID:', clientId);

        Swal.fire({
            title: 'Archiving...',
            text: 'Please wait',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        fetch('/crm/clients/' + clientId + '/archive', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Archived!',
                    text: data.message || 'Client has been archived successfully.',
                    showConfirmButton: false,
                    timer: 2000,
                    toast: true,
                    position: 'top-end'
                }).then(() => {
                    window.location.href = '/crm/clients';
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Archive Failed',
                    text: data.message || 'Failed to archive client. Please try again.',
                    confirmButtonText: 'OK'
                });
            }
        })
        .catch(error => {
            console.error('Archive error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Archive Failed',
                text: 'An error occurred. Please try again.',
                confirmButtonText: 'OK'
            });
        });
    }
    </script>
@endsection
