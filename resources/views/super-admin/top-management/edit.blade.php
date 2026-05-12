@extends('layouts.master')

@section('title', 'Edit Top Management Member')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-md-between gap-2 flex-wrap align-items-center">
            <h3 class="page-title mb-md-3 mb-0">
                <i class="mdi mdi-pencil me-2"></i>Edit Top Management Member
            </h3>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">
                    <i class="mdi mdi-account-edit me-2 text-primary"></i>Update Member Information
                </h4>
                <p class="card-description text-muted">Edit details for {{ $topManagement->name }}</p>

                <form action="{{ route('super-admin.top-management.update', $topManagement->id) }}" method="POST" id="editMemberForm">
                    @csrf
                    @method('PUT')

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
                                   value="{{ old('name', $topManagement->name) }}"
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
                                   value="{{ old('email', $topManagement->email) }}"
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
                                   value="{{ old('designation', $topManagement->designation) }}"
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
                                   value="{{ old('phone', $topManagement->phone) }}"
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
                                       {{ old('is_active', $topManagement->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label" for="is_active">
                                    <strong>Active Status</strong>
                                    <small class="d-block text-muted">Enable this member in the system</small>
                                </label>
                            </div>
                        </div>

                        <!-- Metadata -->
                        <div class="col-12">
                            <div class="alert alert-light border">
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-muted">
                                            <strong>Created:</strong> {{ $topManagement->created_at->format('M d, Y g:i A') }}
                                            @if($topManagement->creator)
                                                by {{ $topManagement->creator->name }}
                                            @endif
                                        </small>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">
                                            <strong>Last Updated:</strong> {{ $topManagement->updated_at->format('M d, Y g:i A') }}
                                            @if($topManagement->updater)
                                                by {{ $topManagement->updater->name }}
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 flex-wrap ">
                        <button type="submit" class="btn btn-gradient-primary me-2">
                            <i class="mdi mdi-content-save"></i> Update Member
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
    const form = document.getElementById('editMemberForm');

    // Real-time phone validation
    if (phoneInput) {
        phoneInput.addEventListener('input', function() {
            const pattern = /^[0-9+\-\s()]+$/;
            if (this.value && !pattern.test(this.value)) {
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
            const pattern = /^[0-9+\-\s()]+$/;
            if (phoneInput.value && !pattern.test(phoneInput.value)) {
                e.preventDefault();
                phoneInput.focus();
                phoneInput.setCustomValidity('Only numbers, +, -, spaces, and parentheses are allowed');
                phoneInput.reportValidity();
                return false;
            }
        });
    }
});
</script>
@endsection

