@extends('layouts.master')

@section('title', 'Reassign Agents')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Reassign Agents</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Reassign Agents from {{ $admin->name }}</h4>
                    <p class="text-muted mb-0">Select agents to reassign and choose a new admin for them.</p>
                </div>
                <div class="card-body">
                    @if($agents->count() > 0)
                        <form action="{{ route('super-admin.users.process-reassignment', $admin) }}" method="POST">
                            @csrf

                            <!-- Select New Admin -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <label for="new_admin_id" class="form-label">Select New Admin <span class="text-danger">*</span></label>
                                    <select name="new_admin_id" id="new_admin_id" class="form-select @error('new_admin_id') is-invalid @enderror" required>
                                        <option value="">Choose an admin...</option>
                                        @foreach($otherAdmins as $otherAdmin)
                                            <option value="{{ $otherAdmin->id }}" {{ old('new_admin_id') == $otherAdmin->id ? 'selected' : '' }}>
                                                {{ $otherAdmin->name }} ({{ $otherAdmin->email }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('new_admin_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Select Agents -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <label class="form-label">Select Agents to Reassign <span class="text-danger">*</span></label>
                                    @error('agent_ids')
                                        <div class="text-danger small mb-2">{{ $message }}</div>
                                    @enderror

                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th width="50">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input" id="select-all">
                                                            <label class="form-check-label" for="select-all"></label>
                                                        </div>
                                                    </th>
                                                    <th>Name</th>
                                                    <th>Email</th>
                                                    <th>Username</th>
                                                    <th>Status</th>
                                                    <th>Last Login</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($agents as $agent)
                                                    <tr>
                                                        <td>
                                                            <div class="form-check">
                                                                <input type="checkbox" class="form-check-input agent-checkbox"
                                                                       name="agent_ids[]" value="{{ $agent->id }}"
                                                                       id="agent_{{ $agent->id }}"
                                                                       {{ in_array($agent->id, old('agent_ids', [])) ? 'checked' : '' }}>
                                                                <label class="form-check-label" for="agent_{{ $agent->id }}"></label>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <div class="d-flex align-items-center">
                                                                <img src="{{ asset('assets/images/faces/face1.jpg') }}"
                                                                     alt="profile" class="rounded-circle me-2" width="32" height="32">
                                                                <div>
                                                                    <h6 class="mb-0">{{ $agent->name }}</h6>
                                                                </div>
                                                            </div>
                                                        </td>
                                                        <td>{{ $agent->email }}</td>
                                                        <td>{{ $agent->username }}</td>
                                                        <td>
                                                            <span class="badge {{ $agent->isActive() ? 'bg-success' : 'bg-danger' }}">
                                                                {{ ucfirst($agent->status) }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            {{ $agent->last_login_at ? $agent->last_login_at->format('M d, Y H:i') : 'Never' }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="row">
                                <div class="col-12">
                                    <div class="d-flex justify-content-between">
                                        <a href="{{ route('super-admin.users.index') }}" class="btn btn-secondary">
                                            <i class="mdi mdi-arrow-left me-1"></i> Back to Users
                                        </a>
                                        <button type="submit" class="btn btn-warning">
                                            <i class="mdi mdi-account-switch me-1"></i> Reassign Selected Agents
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    @else
                        <div class="text-center py-5">
                            <i class="mdi mdi-account-off text-muted" style="font-size: 48px;"></i>
                            <h5 class="text-muted mt-3">No Agents Found</h5>
                            <p class="text-muted">This admin doesn't have any agents assigned.</p>
                            <a href="{{ route('super-admin.users.index') }}" class="btn btn-primary">
                                <i class="mdi mdi-arrow-left me-1"></i> Back to Users
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Select All functionality
    const selectAllCheckbox = document.getElementById('select-all');
    const agentCheckboxes = document.querySelectorAll('.agent-checkbox');

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            agentCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }

    // Update select all checkbox when individual checkboxes change
    agentCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const checkedCount = document.querySelectorAll('.agent-checkbox:checked').length;
            const totalCount = agentCheckboxes.length;

            if (checkedCount === 0) {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = false;
            } else if (checkedCount === totalCount) {
                selectAllCheckbox.checked = true;
                selectAllCheckbox.indeterminate = false;
            } else {
                selectAllCheckbox.checked = false;
                selectAllCheckbox.indeterminate = true;
            }
        });
    });
});
</script>
@endpush
@endsection
