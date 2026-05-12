@extends('layouts.master')

@section('title', 'Edit Tag')

@section('content')

    <div class="row align-items-center">
        <div class="col-md-6 mb-3">
            <h4 class="card-title mb-1">Edit Tag: {{ $tag->name }}</h4>
            <p class="text-muted small mb-0">Update tag information for AI-assisted conversation classification</p>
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

                        <form action="{{ route('crm.tags.update', $tag) }}" method="POST" class="needs-validation" novalidate>
                            @csrf
                            @method('PUT')

                            <div class="row">
                                <div class="col-md-8">
                                    <!-- Tag Name -->
                                    <div class="mb-4">
                                        <label for="name" class="form-label fw-medium">
                                            Tag Name <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                                            id="name" name="name" value="{{ old('name', $tag->name) }}"
                                            placeholder="e.g., Sales Inquiry, Technical Support, Billing Issue" required>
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
                                            placeholder="Describe when this tag should be used...">{{ old('description', $tag->description) }}</textarea>
                                        <div class="form-text">
                                            <i class="mdi mdi-robot me-1"></i>
                                            This description helps the AI assistant understand when to assign this tag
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
                                            <input type="color" class="form-control form-control-color @error('color') is-invalid @enderror"
                                                id="color" name="color" value="{{ old('color', $tag->color) }}" required
                                                style="width: 60px; height: 45px;">
                                            <span id="colorPreview" class="badge px-3 py-2"
                                                style="background-color: {{ old('color', $tag->color) }}; color: white; font-size: 14px;">
                                                <i class="mdi mdi-tag me-1"></i><span id="colorPreviewText">{{ $tag->name }}</span>
                                            </span>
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
                                        <select class="form-select @error('department_id') is-invalid @enderror" id="department_id" name="department_id">
                                            <option value="">Select Department</option>
                                            @foreach($departments as $department)
                                                <option value="{{ $department->id }}" {{ old('department_id', $tag->department_id) == $department->id ? 'selected' : '' }}>
                                                    {{ $department->department_name }} ({{ $department->company->company_name }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="form-text">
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
                                                name="is_active" value="1" {{ old('is_active', $tag->is_active) ? 'checked' : '' }}>
                                            <label class="form-check-label fw-medium" for="is_active">
                                                Status
                                            </label>
                                        </div>
                                        <div class="form-text">
                                            Active tags are available for assignment and visible to AI
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <!-- Tag Info -->
                                    <div class="card bg-light border-0">
                                        <div class="card-body">
                                            <h6 class="card-title">
                                                <i class="mdi mdi-information text-info me-2"></i>Tag Information
                                            </h6>
                                            <ul class="list-unstyled small mb-0">
                                                <li class="mb-2">
                                                    <strong>Created:</strong> {{ $tag->created_at->format('M d, Y') }}
                                                </li>
                                                <li class="mb-2">
                                                    <strong>Created By:</strong> {{ $tag->creator->name ?? 'N/A' }}
                                                </li>
                                                <li class="mb-2">
                                                    <strong>Last Updated:</strong> {{ $tag->updated_at->format('M d, Y') }}
                                                </li>
                                                <li>
                                                    <strong>Conversations:</strong> {{ $tag->conversations_count }}
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Form Actions -->
                            <div class="border-top pt-3 mt-4">
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="mdi mdi-content-save me-1"></i>Update Tag
                                    </button>
                                    <a href="{{ route('crm.tags.show', $tag) }}" class="btn btn-outline-info">
                                        <i class="mdi mdi-eye me-1"></i>View Details
                                    </a>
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
        document.getElementById('color').addEventListener('input', function(e) {
            const color = e.target.value;
            const preview = document.getElementById('colorPreview');
            preview.style.backgroundColor = color;
            
            const rgb = parseInt(color.slice(1), 16);
            const r = (rgb >> 16) & 0xff;
            const g = (rgb >>  8) & 0xff;
            const b = (rgb >>  0) & 0xff;
            const brightness = (r * 299 + g * 587 + b * 114) / 1000;
            preview.style.color = brightness > 128 ? 'black' : 'white';
        });

        // Update preview text with tag name
        document.getElementById('name').addEventListener('input', function(e) {
            const name = e.target.value || 'Preview Tag';
            document.getElementById('colorPreviewText').textContent = name;
        });
    </script>
@endsection

