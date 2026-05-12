@extends('layouts.master')

@section('title', 'Change Password')

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <!-- Header Section -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h4 class="card-title mb-1">Change Password</h4>
                            <p class="text-muted mb-0">Update your account password</p>
                        </div>
                        <a href="{{ route('crm.users.profile') }}" class="btn-outline-secondary">
                            <i class="mdi mdi-arrow-left me-2"></i> Back to Profile
                        </a>
                    </div>

                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <div class="card border-0">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="mdi mdi-key-change me-2 text-warning"></i>
                                        Change Password
                                    </h5>

                                    @if(session('success'))
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <i class="mdi mdi-check-circle me-2"></i>
                                            {{ session('success') }}
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    @endif

                                    @if($errors->any())
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <h6 class="alert-heading">Please fix the following errors:</h6>
                                            <ul class="mb-0">
                                                @foreach($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    @endif

                                    <form method="POST" action="{{ route('crm.users.update-password') }}">
                                        @csrf

                                        <div class="row">
                                            <div class="col-md-12">
                                                <div class="mb-3">
                                                    <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                                                    <input type="password" id="current_password" name="current_password"
                                                        class="form-control @error('current_password') is-invalid @enderror"
                                                        placeholder="Enter your current password" required>
                                                    @error('current_password')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="password" class="form-label">New Password <span class="text-danger">*</span></label>
                                                    <input type="password" id="password" name="password"
                                                        class="form-control @error('password') is-invalid @enderror"
                                                        placeholder="Enter new password" required>
                                                    @error('password')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <div class="form-text">
                                                        <small>Password must be at least 8 characters long</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="password_confirmation" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                                    <input type="password" id="password_confirmation" name="password_confirmation"
                                                        class="form-control"
                                                        placeholder="Confirm new password" required>
                                                    <div class="form-text">
                                                        <small>Re-enter your new password</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Password Strength Indicator -->
                                        <div class="mb-3">
                                            <label class="form-label">Password Strength</label>
                                            <div class="progress mb-2" style="height: 8px;">
                                                <div class="progress-bar" id="passwordStrength" role="progressbar" style="width: 0%"></div>
                                            </div>
                                            <small class="text-muted" id="passwordStrengthText">Enter a password to check strength</small>
                                        </div>

                                        <div class="d-flex justify-content-end gap-2">
                                            <a href="{{ route('crm.users.profile') }}" class="btn btn-outline-secondary">
                                                <i class="mdi mdi-close me-2"></i> Cancel
                                            </a>
                                            <button type="submit" class="btn btn-warning">
                                                <i class="mdi mdi-key-change me-2"></i> Change Password
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- Password Requirements -->
                            <div class="card border-0 bg-light mt-4">
                                <div class="card-body">
                                    <h6 class="card-title mb-3">
                                        <i class="mdi mdi-information me-2 text-info"></i>
                                        Password Requirements
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <ul class="list-unstyled mb-0">
                                                <li class="mb-2">
                                                    <i class="mdi mdi-check-circle text-success me-2"></i>
                                                    At least 8 characters long
                                                </li>
                                                <li class="mb-2">
                                                    <i class="mdi mdi-check-circle text-success me-2"></i>
                                                    Contains uppercase letters
                                                </li>
                                                <li class="mb-2">
                                                    <i class="mdi mdi-check-circle text-success me-2"></i>
                                                    Contains lowercase letters
                                                </li>
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <ul class="list-unstyled mb-0">
                                                <li class="mb-2">
                                                    <i class="mdi mdi-check-circle text-success me-2"></i>
                                                    Contains numbers
                                                </li>
                                                <li class="mb-2">
                                                    <i class="mdi mdi-check-circle text-success me-2"></i>
                                                    Contains special characters
                                                </li>
                                                <li class="mb-2">
                                                    <i class="mdi mdi-check-circle text-success me-2"></i>
                                                    Different from current password
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Security Tips -->
                            <div class="card border-0 bg-light mt-4">
                                <div class="card-body">
                                    <h6 class="card-title mb-3">
                                        <i class="mdi mdi-shield me-2 text-warning"></i>
                                        Security Tips
                                    </h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <h6 class="mb-2">Do's:</h6>
                                                <ul class="list-unstyled mb-0">
                                                    <li class="mb-1">
                                                        <i class="mdi mdi-check text-success me-2"></i>
                                                        Use a mix of letters, numbers, and symbols
                                                    </li>
                                                    <li class="mb-1">
                                                        <i class="mdi mdi-check text-success me-2"></i>
                                                        Make it at least 12 characters long
                                                    </li>
                                                    <li class="mb-1">
                                                        <i class="mdi mdi-check text-success me-2"></i>
                                                        Use different passwords for different accounts
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <h6 class="mb-2">Don'ts:</h6>
                                                <ul class="list-unstyled mb-0">
                                                    <li class="mb-1">
                                                        <i class="mdi mdi-close text-danger me-2"></i>
                                                        Don't use personal information
                                                    </li>
                                                    <li class="mb-1">
                                                        <i class="mdi mdi-close text-danger me-2"></i>
                                                        Don't use common words or phrases
                                                    </li>
                                                    <li class="mb-1">
                                                        <i class="mdi mdi-close text-danger me-2"></i>
                                                        Don't share your password with anyone
                                                    </li>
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
    </div>
@endsection

@push('scripts')
    <script>
        // Password strength checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('passwordStrengthText');

            let strength = 0;
            let feedback = [];

            // Check length
            if (password.length >= 8) {
                strength += 20;
                feedback.push('Length ✓');
            } else {
                feedback.push('At least 8 characters');
            }

            // Check for lowercase
            if (/[a-z]/.test(password)) {
                strength += 20;
                feedback.push('Lowercase ✓');
            } else {
                feedback.push('Lowercase letter');
            }

            // Check for uppercase
            if (/[A-Z]/.test(password)) {
                strength += 20;
                feedback.push('Uppercase ✓');
            } else {
                feedback.push('Uppercase letter');
            }

            // Check for numbers
            if (/[0-9]/.test(password)) {
                strength += 20;
                feedback.push('Number ✓');
            } else {
                feedback.push('Number');
            }

            // Check for special characters
            if (/[^A-Za-z0-9]/.test(password)) {
                strength += 20;
                feedback.push('Special character ✓');
            } else {
                feedback.push('Special character');
            }

            // Update progress bar
            strengthBar.style.width = strength + '%';

            // Update color based on strength
            if (strength <= 40) {
                strengthBar.className = 'progress-bar bg-danger';
                strengthText.className = 'text-danger';
                strengthText.textContent = 'Weak password';
            } else if (strength <= 80) {
                strengthBar.className = 'progress-bar bg-warning';
                strengthText.className = 'text-warning';
                strengthText.textContent = 'Moderate password';
            } else {
                strengthBar.className = 'progress-bar bg-success';
                strengthText.className = 'text-success';
                strengthText.textContent = 'Strong password';
            }
        });

        // Password confirmation validation
        document.getElementById('password_confirmation').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmation = this.value;

            if (password !== confirmation) {
                this.setCustomValidity('Passwords do not match');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
            }
        });
    </script>
@endpush
