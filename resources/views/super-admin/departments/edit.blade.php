@extends('layouts.master')

@section('title', 'Edit Department')

@php
    // Determine route prefix based on current route (manage.* or super-admin.*)
    $routePrefix = str_starts_with(request()->route()->getName(), 'manage.') ? 'manage' : 'super-admin';
    $isSuperAdmin = $routePrefix === 'super-admin';
@endphp

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="page-title-box">
                    <h4 class="page-title">Edit Department</h4>
                </div>
            </div>
        </div>

        <!-- Error Messages -->
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="mdi mdi-alert-circle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="mdi mdi-alert-circle me-2"></i>
                <strong>Please fix the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Form -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <form action="{{ route($routePrefix . '.departments.update', $department->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="mb-3">
                                <label for="company_id" class="form-label">Company <span
                                        class="text-danger">*</span></label>
                                <select class="form-select @error('company_id') is-invalid @enderror" id="company_id"
                                    name="company_id" required>
                                    <option value="">Select Company</option>
                                    @foreach($companies as $company)
                                        <option value="{{ $company->id }}" {{ old('company_id', $department->company_id) == $company->id ? 'selected' : '' }}>
                                            {{ $company->company_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('company_id')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="department_name" class="form-label">Department Name <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('department_name') is-invalid @enderror"
                                    id="department_name" name="department_name"
                                    value="{{ old('department_name', $department->department_name) }}"
                                    placeholder="Enter department name" required>
                                @error('department_name')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="lead_id_prefix" class="form-label">Lead ID Prefix</label>
                                <input type="text" class="form-control @error('lead_id_prefix') is-invalid @enderror"
                                    id="lead_id_prefix" name="lead_id_prefix"
                                    value="{{ old('lead_id_prefix', $department->lead_id_prefix) }}"
                                    placeholder="e.g., CR, ST, AIS" maxlength="10" style="text-transform: uppercase;">
                                <small class="text-muted">
                                    <i class="mdi mdi-information-outline me-1"></i>
                                    Optional. Used to generate Lead IDs (e.g., CR0001, ST0002). Must be unique across all departments.
                                </small>
                                @error('lead_id_prefix')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control @error('description') is-invalid @enderror" id="description"
                                    name="description" rows="3"
                                    placeholder="Enter department description">{{ old('description', $department->description) }}</textarea>
                                @error('description')
                                    <div class="invalid-feedback">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <div class="mb-3 d-none">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                        value="1" {{ old('is_active', $department->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">Active</label>
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route($routePrefix . '.departments.index') }}" class="btn btn-secondary">
                                    <i class="mdi mdi-close me-1"></i> Cancel
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="mdi mdi-check me-1"></i> Update Department
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
