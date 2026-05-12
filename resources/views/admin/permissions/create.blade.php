@extends('layouts.master')

@section('title', 'Create Permission')

@section('content')
    <div class="row">
        <div class="col-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="card-title">Create New Permission</h4>
                        <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary">
                            <i class="mdi mdi-arrow-left"></i> Back to Permissions
                        </a>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <form action="{{ route('admin.permissions.store') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name">Permission Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                        id="name" name="name" value="{{ old('name') }}"
                                        placeholder="e.g., view_users, create_companies" 
                                        pattern="[a-zA-Z_-]+" 
                                        title="Only letters, hyphens, and underscores are allowed"
                                        required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">
                                        Only letters (a-z, A-Z), hyphens (-), and underscores (_) are allowed. No special characters like @, !, #.
                                    </small>
                                </div>
                            </div>
                            <!-- <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="guard_name">Guard Name</label>
                                    <input type="text" class="form-control @error('guard_name') is-invalid @enderror"
                                        id="guard_name" name="guard_name" value="{{ old('guard_name', 'web') }}"
                                        placeholder="web">
                                    @error('guard_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">
                                        Usually 'web' for web authentication
                                    </small>
                                </div>
                            </div> -->
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="mdi mdi-content-save"></i> Create Permission
                                </button>
                                <a href="{{ route('admin.permissions.index') }}" class="btn btn-secondary">
                                    <i class="mdi mdi-close"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const nameInput = document.getElementById('name');
    const form = document.querySelector('form');
    
    // Real-time validation
    nameInput.addEventListener('input', function() {
        const value = this.value;
        const regex = /^[a-zA-Z_-]*$/;
        
        if (value && !regex.test(value)) {
            this.setCustomValidity('Only letters (a-z, A-Z), hyphens (-), and underscores (_) are allowed');
            this.classList.add('is-invalid');
        } else {
            this.setCustomValidity('');
            this.classList.remove('is-invalid');
        }
    });
    
    // Form submission validation
    form.addEventListener('submit', function(e) {
        const value = nameInput.value;
        const regex = /^[a-zA-Z_-]+$/;
        
        if (!regex.test(value)) {
            e.preventDefault();
            nameInput.classList.add('is-invalid');
            nameInput.focus();
            
            // Show custom error message
            let errorDiv = nameInput.parentNode.querySelector('.invalid-feedback');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'invalid-feedback';
                nameInput.parentNode.appendChild(errorDiv);
            }
            errorDiv.textContent = 'Only letters (a-z, A-Z), hyphens (-), and underscores (_) are allowed. No special characters like @, !, #.';
        }
    });
});
</script>
@endpush
