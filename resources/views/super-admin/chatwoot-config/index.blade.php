@extends('layouts.master')

@section('title', 'Chatwoot Configuration')

@section('content')

    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h4 class="font-weight-bold">Your Chatwoot Configuration</h4>
        </div>
        @if($config)
        <div class="col-md-6 mb-3">
            <div class="d-flex gap-3 justify-content-md-end flex-wrap">
                <a href="{{ route('super-admin.chatwoot-config.edit', $config) }}" class="btn btn-primary">
                    <i class="mdi mdi-pencil me-1"></i> Edit Configuration
                </a>
                <form action="{{ route('super-admin.chatwoot-config.test', $config) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-success">
                        <i class="mdi mdi-connection me-1"></i> Test Connection
                    </button>
                </form>
            </div>
        </div>
        @endif
    </div>

    <div class="row">
        <div class="col-12">
            @if ($config)
                <!-- Status Alerts -->
                @if (!$config->is_active)
                    <div class="alert alert-warning mb-3">
                        <i class="mdi mdi-alert me-2"></i>
                        <strong>Configuration Inactive:</strong> Your Chatwoot configuration is currently inactive.
                        Please edit and activate it to use Chatwoot features.
                    </div>
                @endif

                @if ($config->last_test_result && !str_contains($config->last_test_result, 'successful'))
                    @php
                        $isRateLimit =
                            str_contains($config->last_test_result, '429') ||
                            str_contains($config->last_test_result, 'Rate limited');
                        $isAuthError =
                            str_contains($config->last_test_result, '401') ||
                            str_contains($config->last_test_result, 'Invalid email or password');
                    @endphp

                    <div class="alert {{ $isRateLimit ? 'alert-warning' : 'alert-danger' }} mb-3">
                        <i class="mdi {{ $isRateLimit ? 'mdi-clock-alert' : 'mdi-alert-circle' }} me-2"></i>
                        @if ($isRateLimit)
                            <strong>Rate Limited:</strong> Chatwoot is temporarily limiting requests.
                            Please wait a few minutes before testing again.
                        @elseif($isAuthError)
                            <strong>Authentication Error:</strong> Please check your email and password credentials.
                        @else
                            <strong>Connection Issue:</strong> {{ $config->last_test_result }}
                        @endif

                        @if (!$isRateLimit)
                            <br><small class="mt-2 d-block">
                                <i class="mdi mdi-lightbulb me-1"></i>
                                <strong>Tip:</strong> Make sure your Chatwoot server is accessible and your
                                credentials are correct.
                            </small>
                        @endif
                    </div>
                @endif

                <!-- Configuration Cards -->
                <div class="row g-3">
                    <!-- Chatwoot Host Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-web text-primary me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Chatwoot Host</h6>
                                </div>
                                <p class="text-muted mb-0">{{ $config->chatwoot_host ?? 'Not set' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- API Host Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-api text-info me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">API Host</h6>
                                </div>
                                <p class="text-muted mb-0 text-break">{{ $config->chatwoot_api_host ?? 'Not set' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- API Version Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-numeric text-secondary me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">API Version</h6>
                                </div>
                                <p class="text-muted mb-0">{{ $config->chatwoot_api_version ?? 'v1' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Account ID Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-account-box text-warning me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Account ID</h6>
                                </div>
                                <p class="text-muted mb-0">{{ $config->chatwoot_account_id ?? 'Not set' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Email Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-email text-primary me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Email</h6>
                                </div>
                                <p class="text-muted mb-0 text-break">{{ $config->chatwoot_email ?? 'Not set' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- API Key Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-key text-danger me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">API Key</h6>
                                </div>
                                @if ($config->chatwoot_api_key)
                                    <span class="text-success">
                                        <i class="mdi mdi-check-circle me-1"></i>Configured
                                    </span>
                                @else
                                    <span class="text-danger">Not set</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Status Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-toggle-switch text-success me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Status</h6>
                                </div>
                                <span class="badge {{ $config->is_active ? 'bg-success' : 'bg-danger' }}">
                                    {{ $config->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Last Tested Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-clock-outline text-info me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Last Tested</h6>
                                </div>
                                <p class="text-muted mb-0">
                                    @if ($config->last_tested_at)
                                        {{ $config->last_tested_at->format('M d, Y H:i:s') }}
                                    @else
                                        <span class="text-muted">Never tested</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Test Result Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-test-tube text-warning me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Test Result</h6>
                                </div>
                                @if ($config->last_test_result)
                                    <span class="text-{{ str_contains($config->last_test_result, 'successful') ? 'success' : 'danger' }}">
                                        {{ $config->last_test_result }}
                                    </span>
                                @else
                                    <span class="text-muted">No test results</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Created At Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-calendar-plus text-success me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Created</h6>
                                </div>
                                <p class="text-muted mb-0">{{ $config->created_at->format('M d, Y H:i:s') }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Updated At Card -->
                    <div class="col-12 col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="mdi mdi-calendar-edit text-primary me-2" style="font-size: 24px;"></i>
                                    <h6 class="mb-0">Updated</h6>
                                </div>
                                <p class="text-muted mb-0">{{ $config->updated_at->format('M d, Y H:i:s') }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <!-- No Configuration -->
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="mdi mdi-cog mdi-72px text-muted"></i>
                        <h4 class="mt-3">No Chatwoot Configuration</h4>
                        <p class="text-muted">You haven't set up your Chatwoot configuration yet. Configure it now to start
                            using Chatwoot features.</p>

                        <div class="alert alert-info text-start mt-4">
                            <h6><i class="mdi mdi-information me-2"></i>What you'll need:</h6>
                            <ul class="mb-0">
                                <li><strong>Chatwoot Host:</strong> Your Chatwoot host domain (e.g., app.chatwoot.com)</li>
                                <li><strong>API Host:</strong> Full API URL (e.g., https://app.chatwoot.com)</li>
                                <li><strong>Account ID:</strong> Your Chatwoot account ID</li>
                                <li><strong>API Key:</strong> Your Chatwoot API key</li>
                                <li><strong>Email & Password:</strong> Your Chatwoot login credentials</li>
                            </ul>
                        </div>

                        <a href="{{ route('super-admin.chatwoot-config.create') }}" class="btn btn-primary btn-lg">
                            <i class="mdi mdi-plus me-1"></i> Setup Chatwoot Configuration
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- @if ($config) --}}
        <!-- Quick Actions -->
        {{-- <div class="row mt-3">
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="mdi mdi-pencil mdi-24px text-primary"></i>
                        <h6 class="mt-2">Edit Configuration</h6>
                        <p class="text-muted small">Update your Chatwoot settings</p>
                        <a href="{{ route('super-admin.chatwoot-config.edit', $config) }}"
                            class="btn btn-outline-primary btn-sm">
                            Edit
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="mdi mdi-connection mdi-24px text-success"></i>
                        <h6 class="mt-2">Test Connection</h6>
                        <p class="text-muted small">Verify your configuration works</p>
                        <form action="{{ route('super-admin.chatwoot-config.test', $config) }}" method="POST"
                            class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-outline-success btn-sm">
                                Test
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-center">
                    <div class="card-body">
                        <i class="mdi mdi-delete mdi-24px text-danger"></i>
                        <h6 class="mt-2">Delete Configuration</h6>
                        <p class="text-muted small">Remove this configuration</p>
                        <form action="{{ route('super-admin.chatwoot-config.destroy', $config) }}" method="POST"
                            class="d-inline"
                            onsubmit="return confirm('Are you sure you want to delete this configuration?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div> --}}
    {{-- @endif --}}

@endsection
