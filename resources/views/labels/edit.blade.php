@extends('layouts.master')

@section('title', 'Edit Label')

@section('content')
<div class="row">
    <div class="col-lg-8 offset-lg-2">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="card-title mb-1">Edit Label</h4>
                        <p class="text-muted mb-0">Update label details and settings</p>
                    </div>
                    <a href="{{ route('crm.labels.index') }}" class="btn btn-secondary">
                        <i class="mdi mdi-arrow-left me-2"></i>Back
                    </a>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> Please fix the following issues:
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <form action="{{ route('crm.labels.update', $label) }}" method="POST" id="labelForm">
                    @csrf
                    @method('PUT')

                    <!-- Label Name -->
                    <div class="mb-3">
                        <label for="name" class="form-label">
                            Label Name <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" 
                               id="name" name="name" value="{{ old('name', $label->name) }}" 
                               placeholder="e.g., Important, Follow-up Required, VIP" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Label Type -->
                    <div class="mb-3">
                        <label class="form-label">
                            Label Type <span class="text-danger">*</span>
                        </label>
                        <div class="card bg-light">
                            <div class="card-body">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="is_global" 
                                           id="typeGlobal" value="1" {{ old('is_global', $label->is_global) == '1' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="typeGlobal">
                                        <strong><i class="mdi mdi-earth text-success"></i> Global Label</strong>
                                        <p class="text-muted small mb-0">Visible to all users (Super Admin, Admin, Agents). Everyone can see and use this label.</p>
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="is_global" 
                                           id="typeIndividual" value="0" {{ old('is_global', $label->is_global) == '0' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="typeIndividual">
                                        <strong><i class="mdi mdi-account text-info"></i> Individual Label</strong>
                                        <p class="text-muted small mb-0">Only visible to you. Personal organization tool that other users won't see.</p>
                                    </label>
                                </div>
                            </div>
                        </div>
                        @error('is_global')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Departments (Multiple Selection) -->
                    <div class="mb-3">
                        <label for="department_ids" class="form-label">
                            Departments <span class="text-danger">*</span>
                        </label>
                        @php
                            $selectedDeptIds = old('department_ids', $label->departments->pluck('id')->toArray());
                        @endphp
                        <select class="form-select @error('department_ids') is-invalid @enderror @error('department_ids.*') is-invalid @enderror" 
                                id="department_ids" name="department_ids[]" multiple size="5" required>
                            @foreach($departments as $department)
                                <option value="{{ $department->id }}" 
                                        {{ in_array($department->id, $selectedDeptIds) ? 'selected' : '' }}>
                                    {{ $department->department_name }} ({{ $department->company->company_name ?? 'N/A' }})
                                </option>
                            @endforeach
                        </select>
                        @error('department_ids')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        @error('department_ids.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">
                            <i class="mdi mdi-information-outline"></i> 
                            Hold <kbd>Ctrl</kbd> (or <kbd>Cmd</kbd> on Mac) to select multiple departments. 
                            At least one department is required.
                        </small>
                    </div>

                    <!-- Color Picker -->
                    <div class="mb-3">
                        <label for="color" class="form-label">
                            Label Color <span class="text-danger">*</span>
                        </label>
                        <div class="d-flex gap-3 align-items-center">
                            <input type="color" class="form-control form-control-color @error('color') is-invalid @enderror" 
                                   id="color" name="color" value="{{ old('color', $label->color) }}" 
                                   title="Choose label color" style="width: 80px; height: 40px;">
                            <div class="flex-grow-1">
                                <input type="text" class="form-control" id="colorHex" 
                                       value="{{ old('color', $label->color) }}" readonly>
                            </div>
                            <div id="labelPreview" class="badge" style="background-color: {{ old('color', $label->color) }}; color: white; font-size: 14px; padding: 8px 16px;">
                                <i class="mdi mdi-label"></i> <span id="previewName">{{ $label->name }}</span>
                            </div>
                        </div>
                        @error('color')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Choose a color that stands out and is easy to identify</small>
                    </div>

                    <!-- Preset Colors -->
                    <div class="mb-3">
                        <label class="form-label">Quick Color Presets</label>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-sm color-preset" data-color="#dc3545" style="background-color: #dc3545; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#fd7e14" style="background-color: #fd7e14; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#ffc107" style="background-color: #ffc107; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#28a745" style="background-color: #28a745; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#20c997" style="background-color: #20c997; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#17a2b8" style="background-color: #17a2b8; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#007bff" style="background-color: #007bff; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#6610f2" style="background-color: #6610f2; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#e83e8c" style="background-color: #e83e8c; width: 40px; height: 40px; border-radius: 8px;"></button>
                            <button type="button" class="btn btn-sm color-preset" data-color="#6c757d" style="background-color: #6c757d; width: 40px; height: 40px; border-radius: 8px;"></button>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label">Description (Optional)</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" name="description" rows="3" 
                                  placeholder="Add a description to help identify when to use this label...">{{ old('description', $label->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Active Status -->
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" 
                                   name="is_active" value="1" {{ old('is_active', $label->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">
                                <strong>Active</strong>
                                <small class="text-muted d-block">Inactive labels won't appear in the label selection dropdown</small>
                            </label>
                        </div>
                    </div>

                    <!-- Usage Statistics -->
                    <div class="card bg-light mb-4">
                        <div class="card-body">
                            <h6 class="card-title">Usage Statistics</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Times Used:</strong> {{ $label->usage_count }}</p>
                                    <p class="mb-1"><strong>Created:</strong> {{ $label->created_at->format('M d, Y H:i') }}</p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Last Updated:</strong> {{ $label->updated_at->format('M d, Y H:i') }}</p>
                                    <p class="mb-0"><strong>Created By:</strong> {{ $label->creator->name }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.labels.index') }}" class="btn btn-secondary">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="mdi mdi-check me-2"></i>Update Label
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Live preview updates
    const nameInput = document.getElementById('name');
    const colorInput = document.getElementById('color');
    const colorHex = document.getElementById('colorHex');
    const labelPreview = document.getElementById('labelPreview');
    const previewName = document.getElementById('previewName');

    // Update preview on name change
    nameInput.addEventListener('input', function() {
        previewName.textContent = this.value || 'Preview';
    });

    // Update preview on color change
    colorInput.addEventListener('input', function() {
        const color = this.value;
        colorHex.value = color;
        labelPreview.style.backgroundColor = color;
    });

    // Color preset buttons
    document.querySelectorAll('.color-preset').forEach(button => {
        button.addEventListener('click', function() {
            const color = this.dataset.color;
            colorInput.value = color;
            colorHex.value = color;
            labelPreview.style.backgroundColor = color;
        });
    });
</script>
@endpush
@endsection


