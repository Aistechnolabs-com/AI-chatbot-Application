@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-gradient-primary text-white">
                    <h4 class="mb-0">
                        <i class="mdi mdi-email-check"></i> Email Testing Panel
                    </h4>
                    <p class="mb-0 mt-2 small">Test your email configuration and send test emails</p>
                </div>
                <div class="card-body">
                    {{-- Success/Error Messages --}}
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-check-circle me-2"></i>
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-alert-circle me-2"></i>
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <div class="row">
                        {{-- Email Configuration Info --}}
                        <div class="col-lg-5 mb-4">
                            <div class="card border-info">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="mdi mdi-cog"></i> Current Email Configuration</h5>
                                </div>
                                <div class="card-body">
                                    <div class="configuration-item">
                                        <strong><i class="mdi mdi-circle-small text-primary"></i> Mail Driver:</strong>
                                        <span class="badge bg-primary">{{ config('mail.default') }}</span>
                                    </div>
                                    <hr>
                                    <div class="configuration-item">
                                        <strong><i class="mdi mdi-circle-small text-success"></i> SMTP Host:</strong>
                                        <span class="text-muted">{{ config('mail.mailers.smtp.host') }}</span>
                                    </div>
                                    <hr>
                                    <div class="configuration-item">
                                        <strong><i class="mdi mdi-circle-small text-warning"></i> SMTP Port:</strong>
                                        <span class="text-muted">{{ config('mail.mailers.smtp.port') }}</span>
                                    </div>
                                    <hr>
                                    <div class="configuration-item">
                                        <strong><i class="mdi mdi-circle-small text-info"></i> Encryption:</strong>
                                        <span class="badge bg-info">{{ strtoupper(config('mail.mailers.smtp.encryption')) }}</span>
                                    </div>
                                    <hr>
                                    <div class="configuration-item">
                                        <strong><i class="mdi mdi-circle-small text-secondary"></i> Username:</strong>
                                        <span class="text-muted">{{ config('mail.mailers.smtp.username') }}</span>
                                    </div>
                                    <hr>
                                    <div class="configuration-item">
                                        <strong><i class="mdi mdi-circle-small text-primary"></i> From Address:</strong>
                                        <span class="text-muted">{{ config('mail.from.address') }}</span>
                                    </div>
                                    <hr>
                                    <div class="configuration-item">
                                        <strong><i class="mdi mdi-circle-small text-success"></i> From Name:</strong>
                                        <span class="text-muted">{{ config('mail.from.name') }}</span>
                                    </div>

                                    <div class="mt-4">
                                        <button type="button" class="btn btn-outline-info btn-sm w-100" onclick="checkConfiguration()">
                                            <i class="mdi mdi-refresh"></i> Refresh Configuration
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="card border-warning mt-3">
                                <div class="card-header bg-warning text-dark">
                                    <h6 class="mb-0"><i class="mdi mdi-information"></i> Important Notes</h6>
                                </div>
                                <div class="card-body">
                                    <ul class="mb-0 small">
                                        <li>Ensure SMTP credentials are correct in .env file</li>
                                        <li>Check that port 587 is not blocked by firewall</li>
                                        <li>Verify sender email is authorized in Mailgun</li>
                                        <li>Test emails may take a few seconds to arrive</li>
                                        <li>Check spam folder if email doesn't appear</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- Test Email Form --}}
                        <div class="col-lg-7">
                            <div class="card border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="mdi mdi-send"></i> Send Test Email</h5>
                                </div>
                                <div class="card-body">
                                    <form action="{{ route('mail.send-test') }}" method="POST" id="testEmailForm">
                                        @csrf
                                        
                                        <div class="mb-4">
                                            <label for="email" class="form-label">
                                                <i class="mdi mdi-email"></i> Recipient Email Address
                                                <span class="text-danger">*</span>
                                            </label>
                                            <input type="email" 
                                                   class="form-control @error('email') is-invalid @enderror" 
                                                   id="email" 
                                                   name="email" 
                                                   placeholder="Enter email address to test"
                                                   value="{{ old('email', auth()->user()->email ?? '') }}"
                                                   required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">
                                                <i class="mdi mdi-information-outline"></i> 
                                                A test email will be sent to this address
                                            </small>
                                        </div>

                                        <div class="mb-4">
                                            <label for="message" class="form-label">
                                                <i class="mdi mdi-message-text"></i> Custom Message (Optional)
                                            </label>
                                            <textarea class="form-control @error('message') is-invalid @enderror" 
                                                      id="message" 
                                                      name="message" 
                                                      rows="4"
                                                      placeholder="Enter a custom message to include in the test email (optional)">{{ old('message') }}</textarea>
                                            @error('message')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            <small class="text-muted">
                                                <i class="mdi mdi-information-outline"></i> 
                                                Leave blank for default test message
                                            </small>
                                        </div>

                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary btn-lg" id="sendBtn">
                                                <i class="mdi mdi-send"></i> Send Test Email
                                            </button>
                                        </div>
                                    </form>

                                    <hr class="my-4">

                                    <div class="alert alert-info mb-0">
                                        <h6 class="alert-heading">
                                            <i class="mdi mdi-lightbulb-on"></i> What happens when you send?
                                        </h6>
                                        <ul class="mb-0 small">
                                            <li>The system will attempt to send an email using your SMTP configuration</li>
                                            <li>A beautifully formatted test email will be sent to the specified address</li>
                                            <li>You'll see a success or error message based on the result</li>
                                            <li>If successful, check your inbox (and spam folder) for the email</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            {{-- Email Preview --}}
                            <div class="card border-success mt-3">
                                <div class="card-header bg-success text-white">
                                    <h6 class="mb-0"><i class="mdi mdi-eye"></i> What the email will look like</h6>
                                </div>
                                <div class="card-body">
                                    <div class="text-center">
                                        <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 24 24'%3E%3Cpath fill='%2328a745' d='M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z'/%3E%3C/svg%3E" alt="Email">
                                        <p class="mt-2 small text-muted">
                                            The email will include:
                                        </p>
                                        <ul class="text-start small">
                                            <li>✉️ Professional header with AIS CRM branding</li>
                                            <li>📧 Email configuration details</li>
                                            <li>💬 Your custom message (if provided)</li>
                                            <li>✅ Confirmation that email system is working</li>
                                            <li>📋 List of email use cases in the system</li>
                                            <li>🎨 Modern, responsive design</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .configuration-item {
        padding: 5px 0;
    }
    .configuration-item strong {
        display: block;
        margin-bottom: 5px;
        color: #333;
    }
    .bg-gradient-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
</style>

<script>
    // Add loading state to button on submit
    document.getElementById('testEmailForm').addEventListener('submit', function() {
        const btn = document.getElementById('sendBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Sending...';
    });

    // Function to check configuration via API
    function checkConfiguration() {
        fetch('{{ route('mail.check-config') }}')
            .then(response => response.json())
            .then(data => {
                alert('Configuration loaded successfully!\n\n' + JSON.stringify(data.configuration, null, 2));
            })
            .catch(error => {
                alert('Error checking configuration: ' + error);
            });
    }
</script>
@endsection

