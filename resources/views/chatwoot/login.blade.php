@extends('layouts.master')

@section('title', 'Chatwoot Login')

@section('content')

    <div class="chatWootLogin">
            <div class="card border-0 shadow-lg">
                <div class="card-body">
                    <!-- Header -->
                    <div class="text-center mb-4">
                        <div class="mb-3">
                            <i class="mdi mdi-chat-processing" style="font-size: 64px; color: #6f42c1;"></i>
                        </div>
                        <h3 class="font-weight-bold mb-2">Chatwoot Login</h3>
                        <p class="text-muted">Sign in with your Chatwoot credentials to access conversations</p>

                        <!-- Show current CRM user -->
                        @auth
                        <div class="alert alert-info mt-3">
                            <strong>CRM User:</strong> {{ Auth::user()->name }} ({{ Auth::user()->email }})
                        </div>
                        @endauth
                    </div>

                    <!-- Success Message -->
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-check-circle me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Error Messages -->
                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="mdi mdi-alert-circle me-2"></i>
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Login Form -->
                    <form method="POST" action="{{ route('chatwoot.login') }}" id="chatwootLoginForm" class="chatwootLoginForm">
                        @csrf

                        <!-- Email Field -->
                        <div class="form-group mb-4">
                            <label for="chatwoot_email" class="form-label fw-bold">
                                <i class="mdi mdi-email-outline me-1"></i>Chatwoot Email
                            </label>
                            <input
                                type="email"
                                class="form-control @error('chatwoot_email') is-invalid @enderror"
                                id="chatwoot_email"
                                name="chatwoot_email"
                                value="{{ old('chatwoot_email') }}"
                                placeholder="Enter your Chatwoot email"
                                required
                                autofocus
                            >
                            @error('chatwoot_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Password Field -->
                        <div class="form-group mb-4">
                            <label for="chatwoot_password" class="form-label fw-bold">
                                <i class="mdi mdi-lock-outline me-1"></i>Chatwoot Password
                            </label>
                            <div class="input-group">
                                <input
                                    type="password"
                                    class="form-control @error('chatwoot_password') is-invalid @enderror"
                                    id="chatwoot_password"
                                    name="chatwoot_password"
                                    placeholder="Enter your Chatwoot password"
                                    required
                                >
                                <button
                                    class="btn"
                                    type="button"
                                    id="togglePassword"
                                    style="border-left: 0;"
                                >
                                    <i class="mdi mdi-eye-outline" id="toggleIcon"></i>
                                </button>
                                @error('chatwoot_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Remember Password Checkbox -->
                        <div class="form-check mb-4">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                id="remember_password"
                                name="remember_password"
                                value="1"
                            >
                            <label class="form-check-label" for="remember_password">
                                Remember my password (for automatic token refresh)
                            </label>
                            <small class="form-text text-muted d-block mt-1">
                                <i class="mdi mdi-information-outline"></i>
                                Your password will be securely encrypted and stored only on this server.
                            </small>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            class="btn btn-primary btn-lg w-100 mb-3"
                            id="loginBtn"
                        >
                            <i class="mdi mdi-login me-2"></i>
                            <span id="loginBtnText">Sign In to Chatwoot</span>
                            <span id="loginBtnSpinner" class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
                        </button>

                        <!-- Information -->
                        <div class="alert alert-info mb-0" role="alert">
                            <div class="d-flex">
                                <i class="mdi mdi-information-outline me-2 mt-1"></i>
                                <div>
                                    <strong>Note:</strong> Use your Chatwoot account credentials to access conversations.
                                    This is separate from your CRM login.
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Back to Dashboard Link -->
                    <div class="text-center mt-4">
                        <a href="{{ route('dashboard') }}" class="text-muted">
                            <i class="mdi mdi-arrow-left me-1"></i>Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>

            <!-- Help Card -->
            <div class="card border-0 shadow-sm mt-3">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3">
                        <i class="mdi mdi-help-circle-outline text-primary me-2"></i>Need Help?
                    </h6>
                    <ul class="mb-0 ps-3">
                        <li class="mb-2">Make sure you have an active Chatwoot account</li>
                        <li class="mb-2">Check your email and password are correct</li>
                        <li class="mb-2">Contact your administrator if you don't have Chatwoot credentials</li>
                    </ul>
                </div>
            </div>
        </div>


<style>

</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle password visibility
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('chatwoot_password');
    const toggleIcon = document.getElementById('toggleIcon');

    if (togglePassword) {
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            if (type === 'password') {
                toggleIcon.classList.remove('mdi-eye-off-outline');
                toggleIcon.classList.add('mdi-eye-outline');
            } else {
                toggleIcon.classList.remove('mdi-eye-outline');
                toggleIcon.classList.add('mdi-eye-off-outline');
            }
        });
    }

    // Form submission handling
    const form = document.getElementById('chatwootLoginForm');
    const loginBtn = document.getElementById('loginBtn');
    const loginBtnText = document.getElementById('loginBtnText');
    const loginBtnSpinner = document.getElementById('loginBtnSpinner');

    form.addEventListener('submit', function() {
        loginBtn.disabled = true;
        loginBtnText.textContent = 'Signing In...';
        loginBtnSpinner.classList.remove('d-none');
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function(alert) {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);
});
</script>
@endsection

