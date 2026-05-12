@extends('layouts.master')

@section('title', 'View Top Management Member')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="page-header">
            <h3 class="page-title">
                <i class="mdi mdi-account me-2"></i>Top Management Member Details
            </h3>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                    <h4 class="card-title mb-0">
                        <i class="mdi mdi-account-details me-2 text-primary"></i>Member Information
                    </h4>
                    <div>
                        <a href="{{ route('super-admin.top-management.edit', $topManagement->id) }}" class="btn btn-gradient-warning btn-sm me-2">
                            <i class="mdi mdi-pencil"></i> Edit
                        </a>
                        <a href="{{ route('super-admin.top-management.index') }}" class="btn btn-light btn-sm">
                            <i class="mdi mdi-arrow-left"></i> Back to List
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12 mb-4">
                        <div class="text-center">
                            <div class="avatar-circle mx-auto mb-3" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 100px; height: 100px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 36px;">
                                {{ strtoupper(substr($topManagement->name, 0, 1)) }}
                            </div>
                            <h3 class="mb-1">{{ $topManagement->name }}</h3>
                            @if($topManagement->designation)
                                <p class="text-muted mb-2">
                                    <span class="badge bg-info" style="font-size: 14px;">{{ $topManagement->designation }}</span>
                                </p>
                            @endif
                            <span class="badge bg-{{ $topManagement->is_active ? 'success' : 'secondary' }}">
                                {{ $topManagement->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card bg-light border-0 mb-3">
                            <div class="card-body">
                                <h6 class="text-muted mb-3">
                                    <i class="mdi mdi-information me-2"></i>Contact Information
                                </h6>
                                <div class="mb-3">
                                    <label class="text-muted small">Email</label>
                                    <p class="mb-0">
                                        <a href="mailto:{{ $topManagement->email }}" class="text-primary">
                                            <i class="mdi mdi-email me-1"></i>{{ $topManagement->email }}
                                        </a>
                                    </p>
                                </div>
                                <div>
                                    <label class="text-muted small">Phone</label>
                                    <p class="mb-0">
                                        @if($topManagement->phone)
                                            <a href="tel:{{ $topManagement->phone }}" class="text-dark">
                                                <i class="mdi mdi-phone me-1"></i>{{ $topManagement->phone }}
                                            </a>
                                        @else
                                            <span class="text-muted">Not provided</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card bg-light border-0 mb-3">
                            <div class="card-body">
                                <h6 class="text-muted mb-3">
                                    <i class="mdi mdi-clock-outline me-2"></i>Record Information
                                </h6>
                                <div class="mb-3">
                                    <label class="text-muted small">Created</label>
                                    <p class="mb-0">
                                        {{ $topManagement->created_at->format('M d, Y g:i A') }}
                                        @if($topManagement->creator)
                                            <br><small class="text-muted">by {{ $topManagement->creator->name }}</small>
                                        @endif
                                    </p>
                                </div>
                                <div>
                                    <label class="text-muted small">Last Updated</label>
                                    <p class="mb-0">
                                        {{ $topManagement->updated_at->format('M d, Y g:i A') }}
                                        @if($topManagement->updater)
                                            <br><small class="text-muted">by {{ $topManagement->updater->name }}</small>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 flex-wrap ">
                            <a href="{{ route('super-admin.top-management.edit', $topManagement->id) }}" class="btn btn-gradient-warning">
                                <i class="mdi mdi-pencil"></i> Edit Member
                            </a>
                            <button type="button" class="btn btn-gradient-danger" onclick="confirmDelete({{ $topManagement->id }}, '{{ addslashes($topManagement->name) }}')">
                                <i class="mdi mdi-delete"></i> Delete Member
                            </button>
                        </div>
            </div>
        </div>
    </div>
</div>

<script>
// Confirm delete
function confirmDelete(memberId, memberName) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Delete Member?',
            html: 'Are you sure you want to delete <strong>' + memberName + '</strong> from Top Management?<br><small class="text-muted">This action cannot be undone.</small>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="mdi mdi-delete"></i> Yes, Delete',
            cancelButtonText: '<i class="mdi mdi-close"></i> Cancel',
            reverseButtons: true,
            showLoaderOnConfirm: true,
            preConfirm: () => {
                return fetch('/super-admin/top-management/' + memberId, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        throw new Error(data.message || 'Failed to delete member');
                    }
                    return data;
                })
                .catch(error => {
                    Swal.showValidationMessage('Error: ' + error.message);
                    throw error;
                });
            },
            allowOutsideClick: () => !Swal.isLoading()
        }).then((result) => {
            if (result.isConfirmed && result.value && result.value.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Deleted!',
                    text: result.value.message || 'Member deleted successfully.',
                    showConfirmButton: false,
                    timer: 2000,
                    toast: true,
                    position: 'top-end'
                }).then(() => {
                    window.location.href = '{{ route("super-admin.top-management.index") }}';
                });
            }
        });
    } else {
        if (confirm('Are you sure you want to delete ' + memberName + '?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '/super-admin/top-management/' + memberId;

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = document.querySelector('meta[name="csrf-token"]').content;

            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';

            form.appendChild(csrfInput);
            form.appendChild(methodInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
}
</script>
@endsection

