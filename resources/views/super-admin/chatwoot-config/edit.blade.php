@extends('layouts.master')

@section('title', 'Edit Chatwoot Configuration')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Edit Chatwoot Configuration</h4>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Update Chatwoot Configuration</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('super-admin.chatwoot-config.update', $chatwootConfig) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="alert alert-info">
                            <i class="mdi mdi-information me-2"></i>
                            <strong>Configuration Status:</strong>
                            @if($chatwootConfig->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-warning">Inactive</span>
                            @endif
                            @if($chatwootConfig->last_tested_at)
                                - Last tested: {{ $chatwootConfig->last_tested_at->format('M d, Y H:i:s') }}
                            @endif
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="chatwoot_host" class="form-label">Chatwoot Host <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('chatwoot_host') is-invalid @enderror"
                                           id="chatwoot_host" name="chatwoot_host"
                                           value="{{ old('chatwoot_host', $chatwootConfig->chatwoot_host) }}"
                                           placeholder="app.chatwoot.com" required>
                                    @error('chatwoot_host')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">Chatwoot host domain (without protocol)</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="chatwoot_api_host" class="form-label">Chatwoot API Host <span class="text-danger">*</span></label>
                                    <input type="url" class="form-control @error('chatwoot_api_host') is-invalid @enderror"
                                           id="chatwoot_api_host" name="chatwoot_api_host"
                                           value="{{ old('chatwoot_api_host', $chatwootConfig->chatwoot_api_host) }}"
                                           placeholder="https://aisagentstaging.aistechnolabs.com" required>
                                    @error('chatwoot_api_host')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">Base URL with protocol (without /api path)</small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="chatwoot_api_version" class="form-label">API Version</label>
                                    <input type="text" class="form-control @error('chatwoot_api_version') is-invalid @enderror"
                                           id="chatwoot_api_version" name="chatwoot_api_version"
                                           value="{{ old('chatwoot_api_version', $chatwootConfig->chatwoot_api_version ?? 'v1') }}"
                                           placeholder="v1">
                                    @error('chatwoot_api_version')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">API version (default: v1)</small>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="chatwoot_account_id" class="form-label">Account ID <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('chatwoot_account_id') is-invalid @enderror"
                                           id="chatwoot_account_id" name="chatwoot_account_id"
                                           value="{{ old('chatwoot_account_id', $chatwootConfig->chatwoot_account_id) }}" required>
                                    @error('chatwoot_account_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">Your Chatwoot account ID (usually a number)</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="chatwoot_api_key" class="form-label">API Key <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control @error('chatwoot_api_key') is-invalid @enderror"
                                       id="chatwoot_api_key" name="chatwoot_api_key"
                                       value="{{ old('chatwoot_api_key', $chatwootConfig->chatwoot_api_key) }}" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleApiKey">
                                    <i class="mdi mdi-eye"></i>
                                </button>
                                @error('chatwoot_api_key')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <small class="form-text text-muted">Your Chatwoot API key</small>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="chatwoot_email" class="form-label">Chatwoot Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control @error('chatwoot_email') is-invalid @enderror"
                                           id="chatwoot_email" name="chatwoot_email"
                                           value="{{ old('chatwoot_email', $chatwootConfig->chatwoot_email) }}" required>
                                    @error('chatwoot_email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">Your Chatwoot login email</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="chatwoot_password" class="form-label">Chatwoot Password <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="password" class="form-control @error('chatwoot_password') is-invalid @enderror"
                                               id="chatwoot_password" name="chatwoot_password"
                                               value="{{ old('chatwoot_password', $chatwootConfig->chatwoot_password) }}" required>
                                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                            <i class="mdi mdi-eye"></i>
                                        </button>
                                        @error('chatwoot_password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <small class="form-text text-muted">Your Chatwoot login password</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
                                       {{ old('is_active', $chatwootConfig->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    <strong>Active Configuration</strong>
                                </label>
                            </div>
                            <small class="form-text text-muted">Only active configurations will be used for Chatwoot operations</small>
                        </div>


                        @if($chatwootConfig->last_test_result && !str_contains($chatwootConfig->last_test_result, 'successful'))
                            <div class="alert alert-warning">
                                <i class="mdi mdi-alert me-2"></i>
                                <strong>Last Test Result:</strong> {{ $chatwootConfig->last_test_result }}
                            </div>
                        @endif

                        <div class="text-end">
                            <a href="{{ route('super-admin.chatwoot-config.index') }}" class="btn btn-secondary me-2">
                                <i class="mdi mdi-arrow-left me-1"></i> Cancel
                            </a>
                            <form action="{{ route('super-admin.chatwoot-config.test', $chatwootConfig) }}" method="POST" class="d-inline me-2">
                                @csrf
                                <button type="submit" class="btn btn-success">
                                    <i class="mdi mdi-connection me-1"></i> Test Connection
                                </button>
                            </form>
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-check me-1"></i> Update Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Connection Testing Info -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="header-title mb-0">
                        <i class="mdi mdi-information me-2"></i>Connection Testing
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info mb-3">
                        <h6><i class="mdi mdi-lightbulb me-2"></i>How Connection Testing Works:</h6>
                        <ul class="mb-0">
                            <li><strong>Primary Method:</strong> Tests your API Key using the Chatwoot profile endpoint</li>
                            <li><strong>Fallback Method:</strong> If API Key fails, tests email/password authentication</li>
                            <li><strong>Rate Limiting:</strong> If you get a 429 error, wait 5 minutes before testing again</li>
                            <li><strong>Caching:</strong> Successful tests are cached for 30 minutes to avoid repeated API calls</li>
                        </ul>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="alert alert-success">
                                <h6><i class="mdi mdi-check-circle me-2"></i>API Key Method (Recommended)</h6>
                                <p class="mb-0">Faster and more reliable. Get your API key from Chatwoot Settings → Integrations → API.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-warning">
                                <h6><i class="mdi mdi-account-key me-2"></i>Email/Password Fallback</h6>
                                <p class="mb-0">Used as backup if API key fails. Uses your Chatwoot login credentials.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle API Key visibility
document.getElementById('toggleApiKey').addEventListener('click', function() {
    const input = document.getElementById('chatwoot_api_key');
    const icon = this.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'mdi mdi-eye-off';
    } else {
        input.type = 'password';
        icon.className = 'mdi mdi-eye';
    }
});

// Toggle Password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const input = document.getElementById('chatwoot_password');
    const icon = this.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'mdi mdi-eye-off';
    } else {
        input.type = 'password';
        icon.className = 'mdi mdi-eye';
    }
});
</script>
@endsection
