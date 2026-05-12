@extends('layouts.master')

@section('title', 'Clients')

@push('styles')
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        /* Custom Select2 styling for SweetAlert modal */
        .swal2-container .select2-container {
            z-index: 10000 !important;
            display: block !important;
        }

        .select2-container--default .select2-selection--single {
            height: 40px !important;
            border: 1px solid #ced4da !important;
            border-radius: 0.375rem !important;
            display: flex !important;
            align-items: center !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px !important;
            padding-left: 12px !important;
            padding-right: 30px !important;
            color: #495057 !important;
            display: block !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 38px !important;
            top: 1px !important;
            right: 1px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #6c757d !important;
            line-height: 38px !important;
        }

        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #80bdff !important;
            outline: 0 !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25) !important;
        }

        .select2-dropdown {
            border: 1px solid #ced4da !important;
            border-radius: 0.375rem !important;
            z-index: 10001 !important;
        }

        .select2-search--dropdown {
            padding: 8px !important;
        }

        .select2-search--dropdown .select2-search__field {
            border: 1px solid #ced4da !important;
            border-radius: 0.375rem !important;
            padding: 8px 12px !important;
            outline: none !important;
        }

        .select2-search--dropdown .select2-search__field:focus {
            border-color: #80bdff !important;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25) !important;
        }

        .select2-results__option {
            padding: 10px 12px !important;
            line-height: 1.5 !important;
        }

        .select2-results__option--highlighted {
            background-color: #17a2b8 !important;
            color: white !important;
        }

        .select2-results__option--selected {
            background-color: #e9ecef !important;
            color: #495057 !important;
        }

        /* Fix for SweetAlert container */
        .swal2-html-container .select2-container {
            text-align: left !important;
        }

        /* Responsive button group styling */
        .gap-2 {
            gap: 0.5rem !important;
        }

        /* Mobile responsive buttons */
        @media (max-width: 767.98px) {
            .col-md-6.text-md-end .d-flex {
                justify-content: flex-start !important;
            }

            .col-md-6.text-md-end .btn {
                flex: 0 0 auto;
                white-space: nowrap;
            }
        }

        /* Ensure buttons wrap nicely on small screens */
        @media (max-width: 575.98px) {
            .col-md-6.text-md-end .btn {
                font-size: 0.8125rem;
                padding: 0.375rem 0.75rem;
            }

            .col-md-6.text-md-end .btn i {
                font-size: 1rem;
            }
        }
    </style>
@endpush

@push('scripts')
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endpush

@section('content')

    {{--
    <div class="row">
        <div class="col-12">
            <div class="page-header">
                <h3 class="page-title">Clients</h3>
            </div>
        </div>
    </div> --}}

    <!-- Statistics Cards -->
    {{-- <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-gradient-primary card-img-holder text-white h-100">
                <div class="card-body">
                    <img src="{{ asset('assets/images/dashboard/circle.svg') }}" class="card-img-absolute"
                        alt="circle-image" />
                    <h4 class="font-weight-normal mb-3 text-white">Total Clients <i
                            class="mdi mdi-account-multiple mdi-24px float-right text-white"></i></h4>
                    <h2 class="mb-3 text-white">{{ $stats['total'] ?? 0 }}</h2>
                    <h6 class="card-text text-white">All clients</h6>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-gradient-info card-img-holder text-white h-100">
                <div class="card-body">
                    <img src="{{ asset('assets/images/dashboard/circle.svg') }}" class="card-img-absolute"
                        alt="circle-image" />
                    <h4 class="font-weight-normal mb-3 text-white">Visitors <i
                            class="mdi mdi-account-outline mdi-24px float-right text-white"></i></h4>
                    <h2 class="mb-3 text-white">{{ $stats['visitors'] ?? 0 }}</h2>
                    <h6 class="card-text text-white">Anonymous visitors</h6>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-gradient-warning card-img-holder text-white h-100">
                <div class="card-body">
                    <img src="{{ asset('assets/images/dashboard/circle.svg') }}" class="card-img-absolute"
                        alt="circle-image" />
                    <h4 class="font-weight-normal mb-3 text-white">Leads <i
                            class="mdi mdi-account-star mdi-24px float-right text-white"></i></h4>
                    <h2 class="mb-3 text-white">{{ $stats['leads'] ?? 0 }}</h2>
                    <h6 class="card-text text-white">Potential customers</h6>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-6 col-xl-3">
            <div class="card bg-gradient-success card-img-holder text-white h-100">
                <div class="card-body">
                    <img src="{{ asset('assets/images/dashboard/circle.svg') }}" class="card-img-absolute"
                        alt="circle-image" />
                    <h4 class="font-weight-normal mb-3 text-white">Customers <i
                            class="mdi mdi-account-check mdi-24px float-right text-white"></i></h4>
                    <h2 class="mb-3 text-white">{{ $stats['customers'] ?? 0 }}</h2>
                    <h6 class="card-text text-white">Active customers</h6>
                </div>
            </div>
        </div>
    </div> --}}

    <!-- Filters and Actions -->
    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h4 class="card-title mb-0">
                Client Management
                @if(isset($status) && $status === 'inactive')
                    <span class="badge bg-warning ms-2">
                        <i class="mdi mdi-archive"></i> Viewing Archived Clients
                    </span>
                @endif
            </h4>
            <p class="text-muted mb-0">Manage and view all your clients</p>
        </div>
        <div class="col-md-6 text-md-end mb-3">
            <div class="d-flex flex-wrap gap-2 justify-content-md-end justify-content-start">
                <button type="button" class="btn btn-gradient-info btn-sm" onclick="openSendMessageModal()">
                    <i class="mdi mdi-send"></i> Send Outbound
                </button>
                @can('create clients')
                    <a href="{{ route('crm.clients.create') }}" class="btn btn-gradient-primary btn-sm">
                        <i class="mdi mdi-plus"></i> Create Client
                    </a>
                @endcan
                {{-- <button type="button" class="btn btn-gradient-warning btn-sm" onclick="testApi()">
                    <i class="mdi mdi-api"></i> Test API
                </button>
                <button type="button" class="btn btn-gradient-secondary btn-sm" onclick="clearCache()">
                    <i class="mdi mdi-cached"></i> Clear Cache
                </button>
                <button type="button" class="btn btn-gradient-info btn-sm" onclick="runDiagnostic()">
                    <i class="mdi mdi-stethoscope"></i> Diagnose
                </button> --}}
                <button type="button" class="btn btn-gradient-success btn-sm" onclick="syncContacts()">
                    <i class="mdi mdi-sync"></i> Sync Clients
                </button>
                {{-- <a href="{{ route('crm.clients.export') }}" class="btn btn-gradient-info btn-sm">
                    <i class="mdi mdi-download"></i> Export
                </a> --}}
            </div>
        </div>
    </div>
    <div class="card border-0 mb-4">
        <div class="card-body">
            <h6 class="card-title mb-3">
                <i class="mdi mdi-filter me-2 text-primary"></i>
                Search & Filter
            </h6>
            <form method="GET" action="{{ route('crm.clients.index') }}">
                <div class="row g-3">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="search" class="form-label">Search Clients</label>
                        <input type="text" id="search" name="search" class="form-control form-control-sm"
                            placeholder="Search clients..." value="{{ $search }}">
                    </div>
                    <div class="col-12 col-md-6 col-lg-2">
                        <label for="status" class="form-label">Status</label>
                        <select name="status" id="status" class="form-select form-select-sm">
                            <option value="all" {{ (!isset($status) || $status === 'all') ? 'selected' : '' }}>All Clients
                            </option>
                            <option value="active" {{ (isset($status) && $status === 'active') ? 'selected' : '' }}>Active
                                Only</option>
                            <option value="inactive" {{ (isset($status) && $status === 'inactive') ? 'selected' : '' }}>
                                Archived Only</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-6 col-lg-3">
                        <label for="department_id" class="form-label">Department</label>
                        <select name="department_id" id="department_id" class="form-select form-select-sm">
                            <option value="all">All Departments</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" {{ (isset($departmentId) && $departmentId == $department->id) ? 'selected' : '' }}>
                                    {{ $department->department_name }} ({{ $department->company->company_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    {{-- <div class="col-12 col-sm-6 col-md-6 col-lg-3">
                        <label for="type" class="form-label">Contact Type</label>
                        <select name="type" id="type" class="form-select form-select-sm">
                            <option value="all" {{ $type==='all' || !$type ? 'selected' : '' }}>All Types</option>
                            <option value="visitor" {{ $type==='visitor' ? 'selected' : '' }}>Visitors</option>
                            <option value="lead" {{ $type==='lead' ? 'selected' : '' }}>Leads</option>
                            <option value="general" {{ $type==='general' ? 'selected' : '' }}>General</option>
                        </select>
                    </div> --}}
                    <!-- <div class="col-12 col-md-6 col-lg-3">
                                                        <div class="d-flex mt-0 mt-lg-4">
                                                            <span class="text-muted">{{ $clients->count() }} of {{ $clients->total() }} clients</span>
                                                        </div>
                                                </div> -->
                    <div class="col-12 col-md-12 col-lg-3">
                        <label class="form-label d-none d-lg-block">&nbsp;</label>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="mdi mdi-magnify me-1"></i> Search
                            </button>
                            <a href="{{ route('crm.clients.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="mdi mdi-refresh me-1"></i> Clear
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Contacts Table -->
    @if($clients->count() > 0)
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>S.No</th>
                        <th>Client</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Department</th>
                        {{-- <th>Type</th> --}}
                        <!-- <th>AI Conversation</th>
                                                            <th>AI Followup</th> -->
                        {{-- <th>Conversations</th> --}}
                        {{-- <th>Last Updated</th> --}}
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clients as $key => $client)
                        <tr>
                            <td>{{ $clients->firstItem() + $key }}</td>
                            <td>
                                <div>
                                    <h6 class="mb-0">{{ $client->display_name }}</h6>
                                    @php
                                        $idLabel = 'N/A';
                                        if (!is_null($client->client_id) && $client->client_id !== '') {
                                            $idLabel = $client->client_id;
                                        } elseif (!is_null($client->lead_id) && $client->lead_id !== '') {
                                            $idLabel = $client->lead_id;
                                        } else {
                                            $idLabel = 'N/A';
                                        }
                                    @endphp
                                    <small class="text-muted">ID: {{ $idLabel }}</small>
                                </div>
                            </td>
                            <td>
                                @if($client->email)
                                    <a href="mailto:{{ $client->email }}" class="text-primary">
                                        {{ $client->email }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($client->phone)
                                    <a href="tel:{{ $client->formatted_phone ?? $client->phone }}" class="text-primary">
                                        {{ $client->formatted_phone ?? $client->phone }}
                                    </a>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($client->department)
                                    <span class="badge bg-light text-dark">
                                        <i class="mdi mdi-domain me-1"></i> {{ $client->department->department_name }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            {{-- <td>
                                <span
                                    class="badge {{ $client->contact_type === 'visitor' ? 'badge-info' : ($client->contact_type === 'lead' ? 'badge-warning' : 'badge-success') }}">
                                    {{ ucfirst($client->contact_type ?? 'general') }}
                                </span>
                            </td> --}}
                            <!-- <td>
                                                                            <div class="d-flex align-items-center justify-content-center">
                                                                                <div class="form-check form-switch">
                                                                                    <input class="form-check-input ai-toggle"
                                                                                           type="checkbox"
                                                                                           role="switch"
                                                                                           id="aiSwitchClient{{ $client->id }}"
                                                                                           data-client-id="{{ $client->id }}"
                                                                                           data-client-status="{{ $client->status }}"
                                                                                           style="transform: scale(1.3); margin-right: 8px;"
                                                                                           {{ $client->is_ai_active ? 'checked' : '' }}>
                                                                                    <label class="form-check-label d-flex align-items-center ml-0" for="aiSwitchClient{{ $client->id }}">
                                                                                        <span class="badge {{ $client->is_ai_active ? 'bg-success' : 'bg-secondary' }} ai-status-badge">
                                                                                            {{ $client->is_ai_active ? 'Active' : 'Inactive' }}
                                                                                        </span>
                                                                                        @if($client->status === 'inactive')
                                                                                            <small class="text-warning ms-1" title="Client is inactive">
                                                                                                <i class="mdi mdi-alert-circle-outline"></i>
                                                                                            </small>
                                                                                        @endif
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        </td>
                                                                        <td>
                                                                            <div class="form-check form-switch">
                                                                                <input class="form-check-input ai-followup-toggle"
                                                                                       type="checkbox"
                                                                                       role="switch"
                                                                                       id="aiFollowupSwitchClient{{ $client->id }}"
                                                                                       data-client-id="{{ $client->id }}"
                                                                                       style="transform: scale(1.3); margin-right: 8px;"
                                                                                       {{ $client->ai_followup ? 'checked' : '' }}>
                                                                                <label class="form-check-label d-flex align-items-center ml-0" for="aiFollowupSwitchClient{{ $client->id }}">
                                                                                    <span class="badge {{ $client->ai_followup ? 'bg-success' : 'bg-secondary' }} ai-followup-status-badge">
                                                                                        {{ $client->ai_followup ? 'Active' : 'Inactive' }}
                                                                                    </span>
                                                                                </label>
                                                                            </div>

                                                                        </td> -->
                            {{-- <td>
                                <span class="text-muted">
                                    {{ $client->chatwoot_updated_at ? $client->chatwoot_updated_at->diffForHumans() :
                                    ($client->updated_at ? $client->updated_at->diffForHumans() : '—') }}
                                </span>
                            </td> --}}
                            <td>
                                <div class="btn-group" role="group">
                                    @can('view clients')
                                        <a href="{{ route('crm.clients.show', $client->id) }}" class="btn btn-outline-primary btn-sm"
                                            title="View">
                                            <i class="mdi mdi-eye"></i>
                                        </a>
                                    @endcan
                                    @can('edit clients')
                                        <a href="{{ route('crm.clients.edit', $client->id) }}" class="btn btn-outline-warning btn-sm"
                                            title="Edit">
                                            <i class="mdi mdi-pencil"></i>
                                        </a>
                                    @endcan
                                    @if($client->conversations->count() > 0)
                                        <a href="{{ route('conversations.chat', ['conversation_id' => $client->conversations->first()->id]) }}"
                                            target="_blank" class="btn btn-outline-info btn-sm" title="View Conversations">
                                            <i class="mdi mdi-chat"></i>
                                        </a>
                                    @endif
                                    @can('delete clients')
                                        <button type="button" class="btn btn-outline-danger btn-sm" title="Delete"
                                            onclick="confirmDelete({{ $client->id }}, '{{ addslashes($client->display_name) }}')">
                                            <i class="mdi mdi-delete"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Pagination -->

        @if ($clients->hasPages())
            <div class="paginationList">
                {{ $clients->withQueryString()->links('pagination::bootstrap-5') }}
            </div>
        @endif

    @else
        <div class="text-center py-5">
            <i class="mdi mdi-account-multiple mdi-48px text-muted"></i>
            <h5 class="mt-3 text-muted">No clients found</h5>
            <p class="text-muted">
                @if($search || $type !== 'all')
                    Try adjusting your search criteria or
                    <a href="{{ route('crm.clients.index') }}" class="text-primary">clear filters</a>
                @else
                    Get started by syncing clients from Chatwoot or create new clients manually.
                @endif
            </p>
            @if(!$search && $type === 'all')
                <button type="button" class="btn btn-gradient-primary" onclick="syncContacts()">
                    <i class="mdi mdi-sync"></i> Sync Clients Now
                </button>
            @endif
        </div>
    @endif



    <style>
        .badge {
            font-size: 0.75rem;
        }

        /* Enhanced AI Toggle Switch Styling */
        .form-check-input:checked {
            background-color: #28a745;
            border-color: #28a745;
        }

        .form-check-input:focus {
            border-color: #86b7fe;
            outline: 0;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }

        .ai-status-badge {
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .ai-status-badge i {
            font-size: 0.8rem;
        }

        .form-check-input {
            transition: all 0.15s ease-in-out;
        }

        .form-check-input:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .table td {
            vertical-align: middle;
        }

        .form-switch .form-check-input {
            margin-left: 0;
        }
    </style>

    <script>
        // Handle AI toggle switches in clients
        document.addEventListener('DOMContentLoaded', function () {
            const aiToggles = document.querySelectorAll('.ai-toggle');

            aiToggles.forEach(function (toggle) {
                toggle.addEventListener('change', function () {
                    const clientId = this.getAttribute('data-client-id');
                    const isChecked = this.checked;
                    const label = this.nextElementSibling;
                    const badge = label.querySelector('.ai-status-badge');

                    // Disable toggle while processing
                    this.disabled = true;

                    // Show loading state
                    badge.textContent = 'Updating...';
                    badge.className = 'badge bg-warning ai-status-badge';

                    // Send AJAX request
                    fetch(`{{ url('/crm/clients') }}/${clientId}/toggle-ai`, {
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
                                        text: `AI ${data.is_ai_active ? 'enabled' : 'disabled'} for this client`,
                                        showConfirmButton: false,
                                        timer: 2000,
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
                            alert('Network error occurred while updating AI status');
                        })
                        .finally(() => {
                            // Re-enable toggle
                            this.disabled = false;
                        });
                });
            });
        });

        // Handle AI Followup toggle switches in clients
        document.addEventListener('DOMContentLoaded', function () {
            const aiFollowupToggles = document.querySelectorAll('.ai-followup-toggle');

            aiFollowupToggles.forEach(function (toggle) {
                toggle.addEventListener('change', function () {
                    const clientId = this.getAttribute('data-client-id');
                    const isChecked = this.checked;
                    const label = this.nextElementSibling;
                    const badge = label.querySelector('.ai-followup-status-badge');

                    // Disable toggle while processing
                    this.disabled = true;

                    // Show loading state
                    badge.textContent = '';
                    badge.appendChild(document.createTextNode('Updating...'));
                    badge.className = 'badge bg-warning ai-followup-status-badge';

                    // Send AJAX request
                    fetch(`{{ url('/crm/clients') }}/${clientId}/toggle-ai-followup`, {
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
                                badge.textContent = '';
                                badge.appendChild(document.createTextNode(data.ai_followup ? 'Active' : 'Inactive'));
                                badge.className = `badge ${data.ai_followup ? 'bg-success' : 'bg-secondary'} ai-followup-status-badge`;

                                // Show success message
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Success!',
                                        text: `AI Followup ${data.ai_followup ? 'enabled' : 'disabled'} for this client`,
                                        showConfirmButton: false,
                                        timer: 2000,
                                        toast: true,
                                        position: 'top-end'
                                    });
                                }
                            } else {
                                // Revert toggle state on error
                                this.checked = !isChecked;
                                badge.textContent = '';
                                badge.appendChild(document.createTextNode(!isChecked ? 'Active' : 'Inactive'));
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
                                }
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);

                            // Revert toggle state on error
                            this.checked = !isChecked;
                            badge.textContent = '';
                            badge.appendChild(document.createTextNode(!isChecked ? 'Active' : 'Inactive'));
                            badge.className = `badge ${!isChecked ? 'bg-success' : 'bg-secondary'} ai-followup-status-badge`;

                            // Show error message
                            alert('Network error occurred while updating AI Followup status');
                        })
                        .finally(() => {
                            // Re-enable toggle
                            this.disabled = false;
                        });
                });
            });
        });

        function filterByType(type) {
            const url = new URL(window.location);
            url.searchParams.set('type', type);
            url.searchParams.delete('page'); // Reset to first page
            window.location.href = url.toString();
        }

        function testApi() {
            const btn = event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Testing...';
            btn.disabled = true;

            fetch('{{ route("crm.clients.test-api") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    let message = `API Test: ${data.status.toUpperCase()}\n`;
                    message += `Auth: ${data.auth_method || 'Unknown'}\n`;
                    message += `Status: ${data.response_status || 'N/A'}\n`;
                    message += `Type: ${data.response_type || 'Unknown'}\n`;
                    if (data.error) {
                        message += `Error: ${data.error}`;
                    }

                    if (data.status === 'success') {
                        showToast('success', 'API connection successful!');
                    } else {
                        showToast('error', message);
                    }

                    console.log('API Test Results:', data);
                })
                .catch(error => {
                    console.error('API test error:', error);
                    showToast('error', 'API test failed. Check console for details.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }

        function testApi() {
            const btn = event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Testing...';
            btn.disabled = true;

            fetch('{{ route("crm.clients.test-api") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    let message = `API Test: ${data.status.toUpperCase()}\n`;
                    message += `Auth: ${data.auth_method || 'Unknown'}\n`;
                    message += `Status: ${data.response_status || 'N/A'}\n`;
                    message += `Type: ${data.response_type || 'Unknown'}\n`;
                    if (data.error) {
                        message += `Error: ${data.error}`;
                    }

                    if (data.status === 'success') {
                        showToast('success', 'API connection successful!');
                    } else {
                        showToast('error', message);
                    }

                    console.log('API Test Results:', data);
                })
                .catch(error => {
                    console.error('API test error:', error);
                    showToast('error', 'API test failed. Check console for details.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }

        function clearCache() {
            const btn = event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Clearing...';
            btn.disabled = true;

            fetch('{{ route("crm.clients.clear-cache") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    showToast('success', data.message || 'Cache cleared successfully');
                    console.log('Cache cleared:', data);
                })
                .catch(error => {
                    console.error('Clear cache error:', error);
                    showToast('error', 'Failed to clear cache. Check console for details.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }

        function runDiagnostic() {
            const btn = event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Diagnosing...';
            btn.disabled = true;

            fetch('{{ route("crm.clients.diagnose") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Diagnostic Results:', data.diagnostics);

                        let message = 'Diagnostic Complete!\n\n';
                        message += `Environment: ${data.diagnostics.environment}\n`;
                        message += `PHP: ${data.diagnostics.php_version}\n`;
                        message += `Laravel: ${data.diagnostics.laravel_version}\n\n`;

                        message += 'Configuration:\n';
                        message += `Host: ${data.diagnostics.config.host}\n`;
                        message += `API Host: ${data.diagnostics.config.api_host}\n`;
                        message += `Email: ${data.diagnostics.config.email}\n`;
                        message += `Has Password: ${data.diagnostics.config.has_password}\n`;
                        message += `Has API Token: ${data.diagnostics.config.has_api_token}\n`;
                        message += `Token Length: ${data.diagnostics.config.api_token_length}\n\n`;

                        if (data.diagnostics.network.auth_test) {
                            message += `Auth Test: ${data.diagnostics.network.auth_test.status} ${data.diagnostics.network.auth_test.success ? '✓' : '✗'}\n`;
                        }
                        if (data.diagnostics.network.api_test) {
                            message += `API Test: ${data.diagnostics.network.api_test.status} ${data.diagnostics.network.api_test.success ? '✓' : '✗'}\n`;
                        }
                        if (data.diagnostics.network.error) {
                            message += `Network Error: ${data.diagnostics.network.error.message}\n`;
                        }

                        message += `\nDatabase Clients: ${data.diagnostics.database.clients_count || data.diagnostics.database.contacts_count || 0}`;

                        alert(message);
                        showToast('success', 'Diagnostic completed. Check console for full details.');
                    } else {
                        console.error('Diagnostic Error:', data);
                        showToast('error', 'Diagnostic failed: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Diagnostic error:', error);
                    showToast('error', 'Diagnostic failed. Check console for details.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }

        function syncContacts() {
            const btn = event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Syncing...';
            btn.disabled = true;

            fetch('{{ route("crm.clients.sync") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    if (data.message) {
                        let message = data.message;
                        if (data.total) {
                            message += ` (${data.imported || 0} new, ${data.updated || 0} updated)`;
                        }
                        showToast('success', message);
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    } else {
                        showToast('error', data.error || data.details || 'Sync failed');
                    }
                })
                .catch(error => {
                    console.error('Sync error:', error);
                    showToast('error', 'Sync failed: Invalid API response. Please check API configuration.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }

        // Ensure HTTPS URLs in production
        function getSecureUrl(url) {
            if (window.location.protocol === 'https:' && url.startsWith('http:')) {
                return url.replace('http:', 'https:');
            }
            return url;
        }

        // Override fetch globally to fix mixed content issues
        (function () {
            const originalFetch = window.fetch;
            window.fetch = function (url, options) {
                if (typeof url === 'string' && window.location.protocol === 'https:' && url.startsWith('http:')) {
                    url = url.replace('http:', 'https:');
                    console.log('Fixed HTTP to HTTPS:', url);
                }
                return originalFetch.call(this, url, options);
            };
        })();

        function showToast(type, message) {
            // Simple toast implementation
            const toast = document.createElement('div');
            toast.className = `alert alert-${type === 'success' ? 'success' : 'danger'} position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            toast.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <span>${message}</span>
                    <button type="button" class="close" onclick="this.parentElement.parentElement.remove()">
                        <span>&times;</span>
                    </button>
                </div>
            `;

            document.body.appendChild(toast);

            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 5000);
        }

        // Auto-submit search after typing
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                document.getElementById('searchForm').submit();
            }, 1000);
        });

        // Confirm delete with SweetAlert2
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
                            console.log('Reloading page...');
                            window.location.reload();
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
                            window.location.reload();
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

        // Show Laravel session messages
        document.addEventListener('DOMContentLoaded', function () {
            @if(session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '{{ session('success') }}',
                    showConfirmButton: false,
                    timer: 3000,
                    toast: true,
                    position: 'top-end'
                });
            @endif

            @if(session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: '{{ session('error') }}',
                    showConfirmButton: true,
                    confirmButtonText: 'OK'
                });
            @endif
        });

        // ============ SEND WHATSAPP TEMPLATE FUNCTIONALITY ============

        var selectedTemplate = null;
        var templateParameters = [];

        function openSendMessageModal() {
            // Reset state
            selectedTemplate = null;
            templateParameters = [];

            Swal.fire({
                title: '<i class="mdi mdi-send text-info"></i> Send WhatsApp Outbound',
                html: `
                    <div class="send-message-modal">
                        <!-- Step 1: Select Client -->
                        <div class="form-group text-start mb-3">
                            <label class="form-label">
                                <span class="badge bg-primary me-2">1</span>
                                Select Client <span class="text-danger">*</span>
                            </label>
                            <select id="clientSelect" class="form-select" onchange="onClientChange()" style="width: 100%;">
                                <option value="">-- Type to search client by name or phone --</option>
                            </select>
                            <small class="text-muted">Search by client name or phone number</small>
                        </div>

                        <!-- Step 2: WhatsApp Channel (Auto-selected) -->
                        <div id="channelSelectContainer" class="form-group text-start mb-3" style="display: none;">
                            <label class="form-label">
                                <span class="badge bg-success me-2">2</span>
                                WhatsApp Channel <span class="badge bg-info">Auto-selected</span>
                            </label>
                            <select id="channelSelect" class="form-select" onchange="onChannelChange()" disabled>
                                <option value="">-- Select Channel --</option>
                            </select>
                            <small class="text-muted">WhatsApp AIS Agent channel is automatically selected</small>
                        </div>

                        <!-- No Phone Warning -->
                        <div id="noPhoneWarning" class="alert alert-warning" style="display: none;">
                            <i class="mdi mdi-alert"></i>
                            There are no available inboxes to start a conversation with this contact.
                            Please add WhatsApp Mobile number to send the message.
                        </div>

                        <!-- Step 3: WhatsApp Template (Auto-selected) -->
                        <div id="templateSelectContainer" class="form-group text-start mb-3" style="display: none;">
                            <label class="form-label">
                                <span class="badge bg-success me-2">3</span>
                                WhatsApp Template <span class="badge bg-info">Auto-selected</span>
                            </label>
                            <select id="templateSelect" class="form-select" onchange="onTemplateChange()" disabled>
                                <option value="">-- Select Template --</option>
                            </select>
                            <small class="text-muted">WhatsApp template is automatically selected</small>
                        </div>

                        <!-- Template Preview -->
                        <div id="templatePreviewContainer" class="form-group text-start mb-3" style="display: none;">
                            <label class="form-label">
                                <i class="mdi mdi-eye text-info"></i> Template Preview
                            </label>
                            <div id="templatePreview" class="p-3 bg-light border rounded">
                                <!-- Template body will be shown here -->
                            </div>
                        </div>

                        <!-- Step 4: Fill Parameters (if any) -->
                        <div id="parametersContainer" class="form-group text-start mb-3" style="display: none;">
                            <label class="form-label">
                                <span class="badge bg-primary me-2">4</span>
                                Fill Template Parameters <span class="text-danger">*</span>
                            </label>
                            <div id="parametersInputs">
                                <!-- Dynamic parameter inputs will be added here -->
                            </div>
                            <small class="text-muted">Fill in the values for template variables</small>
                        </div>
                    </div>
                `,
                width: '700px',
                showCancelButton: true,
                confirmButtonText: '<i class="mdi mdi-send"></i> Send Template',
                cancelButtonText: '<i class="mdi mdi-close"></i> Cancel',
                confirmButtonColor: '#17a2b8',
                cancelButtonColor: '#6c757d',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                didOpen: () => {
                    loadClients();

                    // Initialize Select2 after a short delay to ensure DOM is ready
                    setTimeout(() => {
                        const $clientSelect = $('#clientSelect');
                        if ($clientSelect.length && typeof $.fn.select2 !== 'undefined') {
                            $clientSelect.select2({
                                placeholder: '-- Type to search client by name or phone --',
                                allowClear: true,
                                width: '100%',
                                dropdownParent: $('.swal2-container'),
                                matcher: function (params, data) {
                                    // If there are no search terms, return all data
                                    if ($.trim(params.term) === '') {
                                        return data;
                                    }

                                    // Search in text (name and phone)
                                    if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) > -1) {
                                        return data;
                                    }

                                    // Search in phone number stored in data-phone attribute
                                    const phone = $(data.element).data('phone');
                                    if (phone && phone.toString().indexOf(params.term) > -1) {
                                        return data;
                                    }

                                    // Return null if no match
                                    return null;
                                }
                            }).on('select2:select', function (e) {
                                onClientChange();
                            });
                        }
                    }, 300);
                },
                preConfirm: () => {
                    return sendTemplateToClient();
                },
                willClose: () => {
                    // Destroy Select2 instance when modal closes
                    const $clientSelect = $('#clientSelect');
                    if ($clientSelect.length && $clientSelect.hasClass('select2-hidden-accessible')) {
                        $clientSelect.select2('destroy');
                    }
                }
            }).then((result) => {
                if (result.isConfirmed && result.value && result.value.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Template Sent!',
                        text: 'Redirecting to conversation...',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        // Redirect to conversation page
                        if (result.value.conversation_id) {
                            window.location.href = '/conversations/chat?conversation=' + result.value.conversation_id;
                        }
                    });
                }
            });
        }

        function loadClients() {
            const clientSelect = document.getElementById('clientSelect');

            fetch('/crm/clients/api/list')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        data.clients.forEach(client => {
                            const option = document.createElement('option');
                            option.value = client.id;
                            option.textContent = `${client.name} ${client.phone ? '(' + client.phone + ')' : '(No phone)'}`;
                            option.dataset.phone = client.phone || '';
                            clientSelect.appendChild(option);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error loading clients:', error);
                    Swal.showValidationMessage('Failed to load clients');
                });
        }

        function onClientChange() {
            const clientSelect = document.getElementById('clientSelect');
            const selectedOption = clientSelect.options[clientSelect.selectedIndex];
            const clientId = clientSelect.value;
            const clientPhone = selectedOption.dataset.phone;

            const channelContainer = document.getElementById('channelSelectContainer');
            const templateContainer = document.getElementById('templateSelectContainer');
            const templatePreviewContainer = document.getElementById('templatePreviewContainer');
            const parametersContainer = document.getElementById('parametersContainer');
            const noPhoneWarning = document.getElementById('noPhoneWarning');

            // Reset downstream selections
            templateContainer.style.display = 'none';
            templatePreviewContainer.style.display = 'none';
            parametersContainer.style.display = 'none';
            selectedTemplate = null;

            if (!clientId) {
                channelContainer.style.display = 'none';
                noPhoneWarning.style.display = 'none';
                return;
            }

            if (!clientPhone) {
                channelContainer.style.display = 'none';
                noPhoneWarning.style.display = 'block';
                return;
            }

            // Load WhatsApp channels for this client
            loadWhatsAppChannels(clientId);
        }

        function loadWhatsAppChannels(clientId) {
            const channelSelect = document.getElementById('channelSelect');
            const channelContainer = document.getElementById('channelSelectContainer');
            const noPhoneWarning = document.getElementById('noPhoneWarning');
            const templateContainer = document.getElementById('templateSelectContainer');
            const templatePreviewContainer = document.getElementById('templatePreviewContainer');
            const parametersContainer = document.getElementById('parametersContainer');

            // Clear existing options and hide downstream
            channelSelect.innerHTML = '<option value="">-- Loading WhatsApp AIS Agent... --</option>';
            templateContainer.style.display = 'none';
            templatePreviewContainer.style.display = 'none';
            parametersContainer.style.display = 'none';

            fetch(`/crm/clients/${clientId}/whatsapp-channels`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.channels && data.channels.length > 0) {
                        // ✅ MODIFIED: Only show "WhatsApp AIS Agent" channel (ID: 5)
                        channelSelect.innerHTML = '';
                        const channel = data.channels[0]; // Only one channel will be returned

                        const option = document.createElement('option');
                        option.value = channel.id;
                        option.textContent = channel.name + ' (Auto-selected)';
                        option.dataset.inboxId = channel.chatwoot_inbox_id;
                        option.selected = true; // Auto-select
                        channelSelect.appendChild(option);

                        channelContainer.style.display = 'block';
                        noPhoneWarning.style.display = 'none';

                        // ✅ AUTO-LOAD TEMPLATE: Automatically load templates for this channel
                        setTimeout(() => {
                            onChannelChange();
                        }, 100);
                    } else {
                        channelContainer.style.display = 'none';
                        noPhoneWarning.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error loading channels:', error);
                    channelSelect.innerHTML = '<option value="">-- Error loading channels --</option>';
                    Swal.showValidationMessage('Failed to load WhatsApp channels');
                });
        }

        function onChannelChange() {
            const channelSelect = document.getElementById('channelSelect');
            const channelId = channelSelect.value;
            const templateContainer = document.getElementById('templateSelectContainer');
            const templatePreviewContainer = document.getElementById('templatePreviewContainer');
            const parametersContainer = document.getElementById('parametersContainer');

            // Reset downstream selections
            templatePreviewContainer.style.display = 'none';
            parametersContainer.style.display = 'none';
            selectedTemplate = null;

            if (!channelId) {
                templateContainer.style.display = 'none';
                return;
            }

            // Load WhatsApp templates for this channel
            loadWhatsAppTemplates(channelId);
        }

        function loadWhatsAppTemplates(channelId) {
            const templateSelect = document.getElementById('templateSelect');
            const templateContainer = document.getElementById('templateSelectContainer');

            // Clear existing options
            templateSelect.innerHTML = '<option value="">-- Loading WhatsApp template... --</option>';

            fetch(`/crm/channels/${channelId}/whatsapp-templates`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.templates && data.templates.length > 0) {
                        // ✅ MODIFIED: Only show template (ID: 43)
                        templateSelect.innerHTML = '';
                        const template = data.templates[0]; // Only one template will be returned

                        const option = document.createElement('option');
                        option.value = template.id;
                        option.textContent = `${template.name} (Auto-selected)`;
                        option.dataset.templateData = JSON.stringify(template);
                        option.selected = true; // Auto-select
                        templateSelect.appendChild(option);

                        templateContainer.style.display = 'block';

                        // ✅ AUTO-SHOW PREVIEW: Automatically show template preview
                        setTimeout(() => {
                            onTemplateChange();
                        }, 100);
                    } else {
                        templateContainer.style.display = 'none';
                        Swal.showValidationMessage('WhatsApp template not found or not approved');
                    }
                })
                .catch(error => {
                    console.error('Error loading templates:', error);
                    templateSelect.innerHTML = '<option value="">-- Error loading templates --</option>';
                    Swal.showValidationMessage('Failed to load WhatsApp templates');
                });
        }

        function onTemplateChange() {
            const templateSelect = document.getElementById('templateSelect');
            const selectedOption = templateSelect.options[templateSelect.selectedIndex];
            const templateId = templateSelect.value;

            const templatePreviewContainer = document.getElementById('templatePreviewContainer');
            const templatePreview = document.getElementById('templatePreview');
            const parametersContainer = document.getElementById('parametersContainer');
            const parametersInputs = document.getElementById('parametersInputs');

            if (!templateId) {
                templatePreviewContainer.style.display = 'none';
                parametersContainer.style.display = 'none';
                selectedTemplate = null;
                return;
            }

            // Parse template data
            selectedTemplate = JSON.parse(selectedOption.dataset.templateData);

            // Show template preview
            templatePreview.innerHTML = `
                <div class="mb-2">
                    <strong>Template:</strong> ${selectedTemplate.name}
                </div>
                <div class="mb-2">
                    <strong>Category:</strong> <span class="badge bg-info">${selectedTemplate.category}</span>
                </div>
                <div class="mb-2">
                    <strong>Language:</strong> ${selectedTemplate.language}
                </div>
                <div class="mt-3">
                    <strong>Message:</strong>
                    <div class="mt-2 p-2 bg-white border rounded" style="white-space: pre-wrap;">${selectedTemplate.body_text}</div>
                </div>
            `;
            templatePreviewContainer.style.display = 'block';

            // Check if template has parameters
            if (selectedTemplate.parameters && selectedTemplate.parameters.length > 0) {
                // Generate parameter inputs
                parametersInputs.innerHTML = '';
                templateParameters = [];

                selectedTemplate.parameters.forEach((param, index) => {
                    const inputGroup = document.createElement('div');
                    inputGroup.className = 'mb-3';
                    inputGroup.innerHTML = `
                        <label class="form-label">Parameter \{\{${param}\}\} <span class="text-danger">*</span></label>
                        <input type="text" id="param_${index}" class="form-control" placeholder="Enter value for \{\{${param}\}\}" required>
                        <small class="text-muted">This will replace \{\{${param}\}\} in the template</small>
                    `;
                    parametersInputs.appendChild(inputGroup);
                    templateParameters.push(param);
                });

                parametersContainer.style.display = 'block';
            } else {
                parametersContainer.style.display = 'none';
                templateParameters = [];
            }
        }

        async function sendTemplateToClient() {
            const clientId = document.getElementById('clientSelect').value;
            const channelId = document.getElementById('channelSelect').value;
            const templateId = document.getElementById('templateSelect').value;

            // Validation
            if (!clientId) {
                Swal.showValidationMessage('Please select a client');
                return false;
            }

            if (!channelId) {
                Swal.showValidationMessage('Please select a WhatsApp channel');
                return false;
            }

            if (!templateId) {
                Swal.showValidationMessage('Please select a WhatsApp template');
                return false;
            }

            // Collect parameter values
            const templateParams = {};
            if (templateParameters && templateParameters.length > 0) {
                for (let i = 0; i < templateParameters.length; i++) {
                    const paramInput = document.getElementById(`param_${i}`);
                    const paramValue = paramInput ? paramInput.value.trim() : '';

                    if (!paramValue) {
                        Swal.showValidationMessage(`Please fill in parameter \{\{${templateParameters[i]}\}\}`);
                        return false;
                    }

                    templateParams[i] = paramValue;
                }
            }

            // Prepare form data
            const formData = new FormData();
            formData.append('client_id', clientId);
            formData.append('channel_id', channelId);
            formData.append('template_id', templateId);

            // Add template parameters
            for (const [key, value] of Object.entries(templateParams)) {
                formData.append(`template_params[${key}]`, value);
            }

            try {
                console.log('Sending WhatsApp template...', {
                    clientId,
                    channelId,
                    templateId,
                    templateName: selectedTemplate?.name,
                    paramsCount: Object.keys(templateParams).length
                });

                const response = await fetch('/crm/clients/send-message', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: formData
                });

                console.log('Response status:', response.status);

                const data = await response.json();
                console.log('Response data:', data);

                if (!response.ok || !data.success) {
                    throw new Error(data.message || data.error || 'Failed to send template');
                }

                return data;

            } catch (error) {
                console.error('Error sending template:', error);
                Swal.showValidationMessage(error.message || 'Failed to send template. Please try again.');
                return false;
            }
        }
    </script>
@endsection