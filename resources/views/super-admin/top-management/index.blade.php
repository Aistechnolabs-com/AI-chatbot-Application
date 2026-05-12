@extends('layouts.master')

@section('title', 'Top Management')

@section('content')
<div class="row align-items-center">
    <div class="col-md-6">
        <h3 class="page-title ">
            <i class="mdi mdi-account-star me-2"></i>Top Management
        </h3>
    </div>
</div>


<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h4 class="card-title mb-0">
                            <i class="mdi mdi-account-group me-2 text-primary"></i>Management Team
                        </h4>
                        <p class="text-muted mb-0 small">Manage your organization's top management members</p>
                    </div>
                    <a href="{{ route('super-admin.top-management.create') }}" class="btn btn-gradient-primary btn-sm">
                        <i class="mdi mdi-plus"></i> Add Member
                    </a>
                </div>

                @if($members->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>S.No</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Designation</th>
                                <th>Phone</th>
                                <th>Status</th>
                                <th>Added By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($members as $index => $member)
                            <tr>
                                <td>{{ $members->firstItem() + $index }}</td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-circle me-2"
                                            style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600;">
                                            {{ strtoupper(substr($member->name, 0, 1)) }}
                                        </div>
                                        <strong>{{ $member->name }}</strong>
                                    </div>
                                </td>
                                <td>
                                    <a href="mailto:{{ $member->email }}" class="text-primary">
                                        <i class="mdi mdi-email me-1"></i>{{ $member->email }}
                                    </a>
                                </td>
                                <td>
                                    @if($member->designation)
                                    <span class="badge bg-info">{{ $member->designation }}</span>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($member->phone)
                                    <a href="tel:{{ $member->phone }}" class="text-dark">
                                        <i class="mdi mdi-phone me-1"></i>{{ $member->phone }}
                                    </a>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input status-toggle" type="checkbox"
                                            id="status-{{ $member->id }}" data-member-id="{{ $member->id }}"
                                            {{ $member->is_active ? 'checked' : '' }}
                                            onchange="toggleStatus({{ $member->id }})">
                                        <label class="form-check-label" for="status-{{ $member->id }}">
                                            <span class="badge bg-{{ $member->is_active ? 'success' : 'secondary' }}"
                                                id="status-badge-{{ $member->id }}">
                                                {{ $member->is_active ? 'Active' : 'Inactive' }}
                                            </span>
                                        </label>
                                    </div>
                                </td>
                                <td>
                                    @if($member->creator)
                                    <small class="text-muted">
                                        {{ $member->creator->name }}<br>
                                        <span class="text-muted"
                                            style="font-size: 11px;">{{ $member->created_at->format('M d, Y') }}</span>
                                    </small>
                                    @else
                                    <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('super-admin.top-management.show', $member->id) }}"
                                            class="btn btn-outline-info btn-sm" title="View">
                                            <i class="mdi mdi-eye"></i>
                                        </a>
                                        <a href="{{ route('super-admin.top-management.edit', $member->id) }}"
                                            class="btn btn-outline-warning btn-sm" title="Edit">
                                            <i class="mdi mdi-pencil"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-danger btn-sm" title="Delete"
                                            onclick="confirmDelete({{ $member->id }}, '{{ addslashes($member->name) }}')">
                                            <i class="mdi mdi-delete"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                @if ($members->hasPages())
                <div class="mt-3">
                    {{ $members->links('pagination::bootstrap-5') }}
                </div>
                @endif
                @else
                <div class="text-center py-5">
                    <i class="mdi mdi-account-star mdi-48px text-muted"></i>
                    <h5 class="mt-3 text-muted">No Top Management Members</h5>
                    <p class="text-muted">Get started by adding your first top management member.</p>
                    <a href="{{ route('super-admin.top-management.create') }}" class="btn btn-gradient-primary">
                        <i class="mdi mdi-plus"></i> Add First Member
                    </a>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
// Toggle status
function toggleStatus(memberId) {
    const toggle = document.getElementById('status-' + memberId);
    const badge = document.getElementById('status-badge-' + memberId);
    const originalState = toggle.checked;

    // Disable toggle while processing
    toggle.disabled = true;

    fetch(`/super-admin/top-management/${memberId}/toggle-status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update badge
                badge.textContent = data.is_active ? 'Active' : 'Inactive';
                badge.className = 'badge bg-' + (data.is_active ? 'success' : 'secondary');

                // Show success message
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: data.message,
                        showConfirmButton: false,
                        timer: 2000,
                        toast: true,
                        position: 'top-end'
                    });
                }
            } else {
                // Revert toggle on error
                toggle.checked = !originalState;

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message || 'Failed to update status',
                        showConfirmButton: true
                    });
                } else {
                    alert(data.message || 'Failed to update status');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Revert toggle on error
            toggle.checked = !originalState;
            alert('An error occurred while updating status');
        })
        .finally(() => {
            toggle.disabled = false;
        });
}

// Confirm delete
function confirmDelete(memberId, memberName) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Delete Member?',
            html: 'Are you sure you want to delete <strong>' + memberName +
                '</strong> from Top Management?<br><small class="text-muted">This action cannot be undone.</small>',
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
                    window.location.reload();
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

// Show Laravel session messages
document.addEventListener('DOMContentLoaded', function() {
    @if(session('success'))
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: '{{ session('
            success ') }}',
            showConfirmButton: false,
            timer: 3000,
            toast: true,
            position: 'top-end'
        });
    }
    @endif

    @if(session('error'))
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: '{{ session('
            error ') }}',
            showConfirmButton: true,
            confirmButtonText: 'OK'
        });
    }
    @endif
});
</script>
@endsection
