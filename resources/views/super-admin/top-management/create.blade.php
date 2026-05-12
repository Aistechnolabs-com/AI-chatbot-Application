@extends('layouts.master')

@section('title', 'Add Top Management Member')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="page-header">
            <h3 class="page-title">
                <i class="mdi mdi-account-plus me-2"></i>Add Top Management Member
            </h3>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">
                    <i class="mdi mdi-account-star me-2 text-primary"></i>Member Information
                </h4>
                <p class="card-description text-muted">Add a new member to the top management team</p>

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Validation Errors:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error:</strong> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form action="{{ route('super-admin.top-management.store') }}" method="POST" id="createMemberForm">
                    @csrf

                    <div class="row">
                        <!-- Name -->
                        <div class="col-md-6 mb-3">
                            <label for="name" class="form-label">
                                Name <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   id="name"
                                   name="name"
                                   value="{{ old('name') }}"
                                   placeholder="Enter full name"
                                   required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Email -->
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">
                                Email <span class="text-danger">*</span>
                            </label>
                            <input type="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   id="email"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="Enter email address"
                                   required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Designation -->
                        <div class="col-md-6 mb-3">
                            <label for="designation" class="form-label">
                                Designation
                            </label>
                            <input type="text"
                                   class="form-control @error('designation') is-invalid @enderror"
                                   id="designation"
                                   name="designation"
                                   value="{{ old('designation') }}"
                                   placeholder="e.g., CEO, CTO, CFO">
                            <small class="form-text text-muted">Optional - Job title or position</small>
                            @error('designation')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Phone -->
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">
                                Phone Number
                            </label>
                            <input type="text"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   id="phone"
                                   name="phone"
                                   value="{{ old('phone') }}"
                                   pattern="[0-9+\-\s()]+"
                                   title="Only numbers, plus (+), minus (-), spaces, and parentheses allowed"
                                   placeholder="e.g., +1 (555) 123-4567">
                            <small class="form-text text-muted">Only numbers, +, -, spaces, and parentheses allowed.</small>
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Status -->
                        <div class="col-12 mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="is_active"
                                       name="is_active"
                                       {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    <strong>Active Status</strong>
                                    <small class="d-block text-muted">Enable this member in the system</small>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-gradient-primary me-2">
                            <i class="mdi mdi-content-save"></i> Save Member
                        </button>
                        <a href="{{ route('super-admin.top-management.index') }}" class="btn btn-light">
                            <i class="mdi mdi-close"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const phoneInput = document.getElementById('phone');
    const form = document.getElementById('createMemberForm');

    // Real-time phone validation
    if (phoneInput) {
        phoneInput.addEventListener('input', function() {
            const pattern = /^[0-9+\-\s()]+$/;
            const value = this.value.trim();

            if (value && !pattern.test(value)) {
                this.setCustomValidity('Only numbers, +, -, spaces, and parentheses are allowed');
                this.classList.add('is-invalid');
            } else {
                this.setCustomValidity('');
                this.classList.remove('is-invalid');
            }
        });
    }

    // Form submission validation
    if (form) {
        form.addEventListener('submit', function(e) {
            console.log('Form submit event triggered');
            console.log('Phone value:', phoneInput ? phoneInput.value : 'N/A');

            if (phoneInput) {
                const pattern = /^[0-9+\-\s()]+$/;
                const value = phoneInput.value.trim();

                if (value && !pattern.test(value)) {
                    console.log('Phone validation failed');
                    e.preventDefault();
                    phoneInput.focus();
                    phoneInput.setCustomValidity('Only numbers, +, -, spaces, and parentheses are allowed');
                    phoneInput.reportValidity();
                    return false;
                }
            }

            console.log('Form validation passed, submitting...');
        });
    }
});

// Show success/error messages
@if(session('success'))
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: '{{ session('success') }}',
            showConfirmButton: false,
            timer: 3000,
            toast: true,
            position: 'top-end'
        });
    }
@endif
</script>
@endsection

