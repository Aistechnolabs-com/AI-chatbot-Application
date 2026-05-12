@extends('layouts.master')

@section('title', 'Create New Tag')

@section('content')
    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h4 class="card-title mb-1">Create New Tag</h4>
            <p class="text-muted small mb-0">Add a new tag for AI-assisted conversation classification</p>
        </div>
        <div class="col-md-6 text-md-end mb-3">
            <a href="{{ route('crm.tags.index') }}" class="btn btn-outline-secondary">
                <i class="mdi mdi-arrow-left me-1"></i>Back to Tags
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <h5 class="alert-heading">
                                <i class="mdi mdi-alert-circle me-2"></i>Validation Errors
                            </h5>
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('crm.tags.store') }}" method="POST" class="needs-validation" novalidate>
                        @csrf

                        <div class="row">
                            <div class="col-md-8">
                                <!-- Tag Name -->
                                <div class="mb-4">
                                    <label for="name" class="form-label fw-medium">
                                        Tag Name <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name"
                                        name="name" value="{{ old('name') }}"
                                        placeholder="e.g., Sales Inquiry, Technical Support, Billing Issue" required>
                                    <div class="form-text">
                                        <i class="mdi mdi-information-outline me-1"></i>
                                        Choose a clear, descriptive name for this tag
                                    </div>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Description -->
                                <div class="mb-4">
                                    <label for="description" class="form-label fw-medium">
                                        Description <span class="text-danger">*</span>
                                        <span class="badge bg-info ms-2">For AI Assistant</span>
                                    </label>
                                    <textarea class="form-control @error('description') is-invalid @enderror"
                                        id="description" name="description" rows="5" required
                                        placeholder="Describe when this tag should be used. Be specific to help the AI understand when to apply this tag...">{{ old('description') }}</textarea>
                                    <div class="form-text">
                                        <i class="mdi mdi-robot me-1"></i>
                                        <strong>Important:</strong> This description helps the AI assistant understand when
                                        to assign this tag to conversations.
                                        Be clear and specific about the criteria for using this tag.
                                    </div>
                                    <div class="form-text mt-2">
                                        <strong>Example:</strong> "Use this tag for conversations where customers are asking
                                        about product pricing, payment plans, or requesting quotes."
                                    </div>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Color -->
                                <div class="mb-4">
                                    <label for="color" class="form-label fw-medium">
                                        Tag Color <span class="text-danger">*</span>
                                    </label>
                                    <div class="d-flex align-items-center gap-3">
                                        <input type="color"
                                            class="form-control form-control-color @error('color') is-invalid @enderror"
                                            id="color" name="color" value="{{ old('color', '#007bff') }}" required
                                            style="width: 60px; height: 45px;">
                                        <span id="colorPreview" class="badge px-3 py-2"
                                            style="background-color: {{ old('color', '#007bff') }}; color: white; font-size: 14px;">
                                            <i class="mdi mdi-tag me-1"></i><span id="colorPreviewText">Preview Tag</span>
                                        </span>
                                        <div class="flex-grow-1">
                                            <div class="form-text mb-0">
                                                <i class="mdi mdi-palette me-1"></i>
                                                Choose a color that will help visually identify this tag type
                                            </div>
                                        </div>
                                    </div>
                                    @error('color')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Department -->
                                <div class="mb-4">
                                    <label for="department_id" class="form-label fw-medium">
                                        Department
                                    </label>
                                    <select class="form-select @error('department_id') is-invalid @enderror"
                                        id="department_id" name="department_id">
                                        <option value="">Select Department</option>
                                        @foreach($departments as $department)
                                            <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                                {{ $department->department_name }} ({{ $department->company->company_name }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">
                                        <i class="mdi mdi-information-outline me-1"></i>
                                        Optionally assign this tag to a specific department
                                    </div>
                                    @error('department_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Status -->
                                <div class="mb-4">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="is_active"
                                            name="is_active" value="1" checked>
                                        <label class="form-check-label fw-medium" for="is_active">
                                            Status
                                        </label>
                                    </div>
                                    <div class="form-text">
                                        <i class="mdi mdi-information-outline me-1"></i>
                                        Active tags are available for assignment to conversations and visible to AI
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <!-- Info Card -->
                                <div class="card bg-light border-0">
                                    <div class="card-body">
                                        <h6 class="card-title">
                                            <i class="mdi mdi-lightbulb-on text-warning me-2"></i>Tag Guidelines
                                        </h6>
                                        <ul class="small mb-0 ps-3">
                                            <li class="mb-2">
                                                <strong>Be Specific:</strong> Use clear, descriptive names that indicate the
                                                tag's purpose
                                            </li>
                                            <li class="mb-2">
                                                <strong>AI-Friendly:</strong> Write descriptions that clearly explain when
                                                the tag should be used
                                            </li>
                                            <li class="mb-2">
                                                <strong>Examples:</strong> Include examples in descriptions to help AI
                                                understand context
                                            </li>
                                            <li class="mb-2">
                                                <strong>Consistency:</strong> Use consistent naming patterns across related
                                                tags
                                            </li>
                                            <li>
                                                <strong>Color Coding:</strong> Use similar colors for related tag categories
                                            </li>
                                        </ul>
                                    </div>
                                </div>

                                <!-- Example Card -->
                                <div class="card bg-primary bg-opacity-10 border-primary mt-3">
                                    <div class="card-body">
                                        <h6 class="card-title text-primary">
                                            <i class="mdi mdi-information me-2"></i>AI Integration
                                        </h6>
                                        <p class="small mb-0">
                                            Tags with clear descriptions enable the AI assistant to automatically categorize
                                            conversations, making it easier to filter, search, and analyze customer
                                            interactions.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="border-top pt-3 mt-4">
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-content-save me-1"></i>Create Tag
                                </button>
                                <button type="reset" class="btn btn-outline-secondary">
                                    <i class="mdi mdi-refresh me-1"></i>Reset
                                </button>
                                <a href="{{ route('crm.tags.index') }}" class="btn btn-outline-secondary">
                                    <i class="mdi mdi-cancel me-1"></i>Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>


    <script>
        // Color preview update
        document.getElementById('color').addEventListener('input', function (e) {
            const color = e.target.value;
            const preview = document.getElementById('colorPreview');
            preview.style.backgroundColor = color;

            // Determine if text should be white or black based on color brightness
            const rgb = parseInt(color.slice(1), 16);
            const r = (rgb >> 16) & 0xff;
            const g = (rgb >> 8) & 0xff;
            const b = (rgb >> 0) & 0xff;
            const brightness = (r * 299 + g * 587 + b * 114) / 1000;
            preview.style.color = brightness > 128 ? 'black' : 'white';
        });

        // Update preview text with tag name
        document.getElementById('name').addEventListener('input', function (e) {
            const name = e.target.value || 'Preview Tag';
            document.getElementById('colorPreviewText').textContent = name;
        });

        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()
    </script>

    <style>
        .form-control-color {
            cursor: pointer;
        }

        .was-validated .form-control:invalid,
        .form-control.is-invalid {
            border-color: #dc3545;
            padding-right: calc(1.5em + 0.75rem);
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right calc(0.375em + 0.1875rem) center;
            background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
        }
    </style>
@endsection
