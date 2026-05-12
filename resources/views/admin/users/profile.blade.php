@extends('layouts.master')

@section('title', 'My Profile')

@section('content')
    <style>
        .profile-badge {
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            max-width: 100%;
            min-width: 0;
        }

        .profile-badge-text {
            max-width: 140px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
    </style>
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <!-- Header Section -->
                    <div class="mb-4">
                        <h4 class="card-title mb-1">My Profile</h4>
                        <p class="text-muted mb-0">View your account information and details</p>
                    </div>

                    <div class="row">
                        <!-- Profile Card -->
                        <div class="col-md-4">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <div class="mb-3">
                                        {{-- <div class="avatar-lg mx-auto mb-3">
                                            <div class="avatar-title bg-primary rounded-circle">
                                                <i class="mdi mdi-account text-white fs-1"></i>
                                            </div>
                                        </div> --}}
                                        <h4 class="mb-1">{{ $user->name }}</h4>
                                        <p class="text-muted mb-2">{{ $user->username }}</p>

                                        <!-- Role Badge -->
                                        @php
                                            $userRole = $user->roles->first();
                                        @endphp
                                        @if($user->hasRole('super_admin'))
                                            <span class="badge bg-primary fs-6 mb-2">
                                                <i class="mdi mdi-crown me-1"></i>Super Admin
                                            </span>
                                        @elseif($user->hasRole('admin'))
                                            <span class="badge bg-danger fs-6 mb-2">
                                                <i class="mdi mdi-shield-account me-1"></i>Admin
                                            </span>
                                        @elseif($user->hasRole('agent'))
                                            <span class="badge bg-success fs-6 mb-2">
                                                <i class="mdi mdi-account me-1"></i>Agent
                                            </span>
                                        @elseif($userRole)
                                            <span class="badge bg-info fs-6 mb-2">
                                                <i class="mdi mdi-tag-account me-1"></i>{{ ucwords(str_replace('_', ' ', $userRole->name)) }}
                                            </span>
                                        @else
                                            <span class="badge bg-warning fs-6 mb-2">
                                                <i class="mdi mdi-help-circle me-1"></i>No Role
                                            </span>
                                        @endif

                                        <!-- Status Badge -->
                                        @if($user->status == 'active')
                                            <span class="badge bg-success fs-6">
                                                <i class="mdi mdi-check-circle me-1"></i>Active
                                            </span>
                                        @else
                                            <span class="badge bg-warning fs-6">
                                                <i class="mdi mdi-clock me-1"></i>Inactive
                                            </span>
                                        @endif
                                    </div>

                                    <hr>

                                    <!-- Account Information -->
                                    <div class="text-start">
                                        <h6 class="mb-3">Account Information</h6>
                                        <div class="mb-2">
                                            <strong>Member Since:</strong><br>
                                            <small class="text-muted">{{ $user->created_at->format('M d, Y') }}</small>
                                        </div>
                                        @if($user->last_login_at)
                                            <div class="mb-2">
                                                <strong>Last Login:</strong><br>
                                                <small
                                                    class="text-muted">{{ $user->last_login_at->format('M d, Y H:i') }}</small>
                                            </div>
                                        @endif
                                        <div class="mb-2">
                                            <strong>Profile Updated:</strong><br>
                                            <small class="text-muted">{{ $user->updated_at->format('M d, Y H:i') }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Profile Information -->
                        <div class="col-md-8">
                            <div class="card border-0">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="mdi mdi-account-details me-2 text-primary"></i>
                                        Profile Information
                                    </h5>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label class="form-label text-muted small">Full Name</label>
                                                <p class="fw-semibold mb-0">{{ $user->name }}</p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label class="form-label text-muted small">Username</label>
                                                <p class="fw-semibold mb-0">{{ $user->username }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label class="form-label text-muted small">Email Address</label>
                                                <p class="fw-semibold mb-0">
                                                    <i
                                                        class="mdi mdi-email-outline me-2 text-primary"></i>{{ $user->email }}
                                                </p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-4">
                                                <label class="form-label text-muted small">Phone Number</label>
                                                <p class="fw-semibold mb-0">
                                                    @if($user->phone)
                                                        <i
                                                            class="mdi mdi-phone-outline me-2 text-primary"></i>{{ $user->phone }}
                                                    @else
                                                        <span class="text-muted">Not provided</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Access Configuration Section -->
                            @if(!$user->isSuperAdmin())
                                <div class="card border-0 mt-4">
                                    <div class="card-body">
                                        <h5 class="card-title mb-4">
                                            <i class="mdi mdi-lock-open-outline me-2 text-primary"></i>
                                            My Access Configuration
                                        </h5>

                                        @if($user->companies->isEmpty() && $user->departments->isEmpty() && $user->channels->isEmpty())
                                            <div class="alert alert-info mb-0">
                                                <i class="mdi mdi-information-outline me-2"></i>
                                                No specific access configuration assigned to your account.
                                            </div>
                                        @else
                                            <div class="row">
                                                <!-- Companies -->
                                                <div class="col-md-6 col-lg-6 col-xl-4 mb-3">
                                                    <div class="border rounded p-3 h-100"
                                                        style="background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);">
                                                        <h6 class="mb-3">
                                                            <i class="mdi mdi-office-building me-2 text-info"></i>
                                                            Companies
                                                            <span class="badge bg-info ms-2">{{ $user->companies->count() }}</span>
                                                        </h6>
                                                        @if($user->companies->isNotEmpty())
                                                            <div class="d-flex flex-wrap gap-2">
                                                                @foreach($user->companies as $company)
                                                                    <span class="badge bg-white text-dark border shadow-sm profile-badge"
                                                                        title="{{ $company->company_name }}">
                                                                        <i class="mdi mdi-domain me-1 text-info"></i>
                                                                        <span class="profile-badge-text">
                                                                            {{ $company->company_name }}
                                                                        </span>
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <p class="text-muted small mb-0">No companies assigned</p>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Departments -->
                                                <div class="col-md-6 col-lg-6 col-xl-4 mb-3">
                                                    <div class="border rounded p-3 h-100"
                                                        style="background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);">
                                                        <h6 class="mb-3">
                                                            <i class="mdi mdi-folder-multiple-outline me-2 text-success"></i>
                                                            Departments
                                                            <span
                                                                class="badge bg-success ms-2">{{ $user->departments->count() }}</span>
                                                        </h6>
                                                        @if($user->departments->isNotEmpty())
                                                            <div class="d-flex flex-wrap gap-2">
                                                                @foreach($user->departments as $department)
                                                                    <span class="badge bg-white text-dark border shadow-sm profile-badge"
                                                                        title="Company: {{ $department->company->company_name ?? 'N/A' }}&#10;{{ $department->department_name }}">
                                                                        <i class="mdi mdi-folder-outline me-1 text-success"></i>
                                                                        <span class="profile-badge-text">
                                                                            {{ $department->department_name }}
                                                                        </span>
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <p class="text-muted small mb-0">No departments assigned</p>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Channels -->
                                                <div class="col-md-6 col-lg-6 col-xl-4 mb-3">
                                                    <div class="border rounded p-3 h-100"
                                                        style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);">
                                                        <h6 class="mb-3">
                                                            <i class="mdi mdi-message-text-outline me-2 text-warning"></i>
                                                            Channels
                                                            <span
                                                                class="badge bg-warning text-dark ms-2">{{ $user->channels->count() }}</span>
                                                        </h6>
                                                        @if($user->channels->isNotEmpty())
                                                            <div class="d-flex flex-wrap gap-2">
                                                                @foreach($user->channels as $channel)
                                                                    @php
                                                                        $channelIcon = '';
                                                                        $channelColor = '';
                                                                        switch ($channel->type) {
                                                                            case 'whatsapp':
                                                                            case 'whatsapp_direct':
                                                                                $channelIcon = 'mdi mdi-whatsapp';
                                                                                $channelColor = 'text-success';
                                                                                break;
                                                                            case 'facebook':
                                                                                $channelIcon = 'mdi mdi-facebook';
                                                                                $channelColor = 'text-primary';
                                                                                break;
                                                                            case 'instagram':
                                                                                $channelIcon = 'mdi mdi-instagram';
                                                                                $channelColor = 'text-danger';
                                                                                break;
                                                                            case 'email':
                                                                                $channelIcon = 'mdi mdi-email';
                                                                                $channelColor = 'text-info';
                                                                                break;
                                                                            case 'telegram':
                                                                                $channelIcon = 'mdi mdi-telegram';
                                                                                $channelColor = 'text-info';
                                                                                break;
                                                                            case 'website':
                                                                                $channelIcon = 'mdi mdi-web';
                                                                                $channelColor = 'text-purple';
                                                                                break;
                                                                            default:
                                                                                $channelIcon = 'mdi mdi-message-text';
                                                                                $channelColor = 'text-secondary';
                                                                        }
                                                                    @endphp
                                                                    <span class="badge bg-white text-dark border shadow-sm profile-badge"
                                                                        title="{{ $channel->name }}">
                                                                        <i class="{{ $channelIcon }} me-1 {{ $channelColor }}"></i>
                                                                        <span class="profile-badge-text">
                                                                            {{ $channel->name }}
                                                                        </span>
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @else
                                                            <p class="text-muted small mb-0">No channels assigned</p>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <!-- Quick Actions -->
                            <div class="card border-0 mt-0 mt-md-4 ">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                        Quick Actions
                                    </h5>
                                    <div class="row">
                                        <!-- <div class="col-md-6">
                                                    <div class="d-grid gap-2">
                                                     <a href="{{ route('crm.users.change-password') }}" class="btn btn-outline-warning">
                                                        <i class="mdi mdi-key-change me-2"></i> Change Password
                                                    </a>
                                                        <a href="{{ route('dashboard') }}" class="btn btn-outline-primary">
                                                            <i class="mdi mdi-view-dashboard me-2"></i> Go to Dashboard
                                                        </a>
                                                    </div>
                                                </div> -->
                                        @if($user->hasRole('admin') || $user->hasRole('super_admin'))
                                            <div class="col-md-6">
                                                <div class="d-grid">
                                                    <a href="{{ route('crm.users.index') }}" class="btn btn-outline-info">
                                                        <i class="mdi mdi-account-group me-2"></i> Manage Users
                                                    </a>
                                                </div>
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
    </div>
@endsection