@extends('layouts.master')

@section('title', 'Setup Chatwoot Configuration')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Setup Chatwoot Configuration</h4>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Chatwoot Configuration</h4>
                </div>
                <div class="card-body">
                    <form action="{{ route('super-admin.chatwoot-config.store') }}" method="POST">
                        @csrf

                        <div class="alert alert-info">
                            <i class="mdi mdi-information me-2"></i>
                            <strong>Setup Instructions:</strong>
                            <ol class="mb-0 mt-2">
                                <li>Log in to your Chatwoot instance</li>
                                <li>Go to Settings → Profile Settings → Access Token</li>
                                <li>Generate a new access token</li>
                                <li>Copy the token and your account details below</li>
                            </ol>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="chatwoot_host" class="form-label">Chatwoot Host <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('chatwoot_host') is-invalid @enderror"
                                           id="chatwoot_host" name="chatwoot_host" value="{{ old('chatwoot_host') }}"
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
                                           id="chatwoot_api_host" name="chatwoot_api_host" value="{{ old('chatwoot_api_host') }}"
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
                                           id="chatwoot_api_version" name="chatwoot_api_version" value="{{ old('chatwoot_api_version', 'v1') }}"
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
                                           id="chatwoot_account_id" name="chatwoot_account_id" value="{{ old('chatwoot_account_id') }}" required>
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
                                       id="chatwoot_api_key" name="chatwoot_api_key" value="{{ old('chatwoot_api_key') }}" required>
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
                                           id="chatwoot_email" name="chatwoot_email" value="{{ old('chatwoot_email') }}" required>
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
                                               id="chatwoot_password" name="chatwoot_password" value="{{ old('chatwoot_password') }}" required>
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

                        <div class="alert alert-warning">
                            <i class="mdi mdi-shield-check me-2"></i>
                            <strong>Security Note:</strong> Your API access token will be encrypted and stored securely.
                            Only you (as the super admin) will have access to this configuration.
                        </div>

                        <div class="text-end">
                            <a href="{{ route('super-admin.chatwoot-config.index') }}" class="btn btn-secondary me-2">
                                <i class="mdi mdi-arrow-left me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-check me-1"></i> Save Configuration
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Help Card -->
            <div class="card mt-3">
                <div class="card-header">
                    <h5 class="header-title">Need Help?</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="mdi mdi-help-circle me-2"></i>How to find your Account ID:</h6>
                            <ol class="small">
                                <li>Log in to your Chatwoot instance</li>
                                <li>Look at the URL in your browser</li>
                                <li>The account ID is the number after "/app/accounts/"</li>
                                <li>Example: https://app.chatwoot.com/app/accounts/<strong>123</strong>/dashboard</li>
                            </ol>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="mdi mdi-key me-2"></i>How to generate Access Token:</h6>
                            <ol class="small">
                                <li>Go to Profile Settings in Chatwoot</li>
                                <li>Click on "Access Token" tab</li>
                                <li>Click "Generate new token"</li>
                                <li>Copy the generated token</li>
                            </ol>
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
