@extends('layouts.master')

@section('title', 'Edit Follow-up Time')

@section('content')

<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title">Edit Follow-up Time: {{ $followUpTime->title }}</h4>
    </div>
    <div class="col-md-6 text-md-end mb-3">
        <a href="{{ route('crm.follow-up-times.index') }}" class="btn btn-secondary btn-sm">
            <i class="mdi mdi-arrow-left"></i> Back to Follow-up Times
        </a>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-body">
                <form action="{{ route('crm.follow-up-times.update', $followUpTime) }}" method="POST" id="followUpTimeForm">
                    @csrf
                    @method('PUT')

                    <h5 class="mb-3">Basic Information</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="title">Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('title') is-invalid @enderror"
                                        id="title" name="title" value="{{ old('title', $followUpTime->title) }}"
                                        placeholder="e.g., First Follow-up">
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="key">Key <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('key') is-invalid @enderror"
                                        id="key" name="key" value="{{ old('key', $followUpTime->key) }}"
                                        placeholder="e.g., followup1"
                                        pattern="[a-z0-9_-]+"
                                        title="Only lowercase letters, numbers, hyphens, and underscores allowed. No spaces or uppercase letters."
                                        required>
                                <small class="form-text text-muted">Only lowercase letters, numbers, hyphens (_), and dashes (-). No spaces or uppercase.</small>
                                @error('key')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                                            <h5 class="mb-3 mt-4">Duration Configuration</h5>
                    <div class="card bg-light">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="hours">Hours</label>
                                        <input type="number" class="form-control @error('hours') is-invalid @enderror"
                                                id="hours" name="hours" value="{{ old('hours', $followUpTime->hours) }}"
                                                min="0" max="8760" onchange="updateTotalMinutes()">
                                        @error('hours')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label" for="minutes">Minutes</label>
                                        <input type="number" class="form-control @error('minutes') is-invalid @enderror"
                                                id="minutes" name="minutes" value="{{ old('minutes', $followUpTime->minutes) }}"
                                                min="0" max="59" onchange="updateTotalMinutes()">
                                        @error('minutes')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-info mb-0">
                                <strong>Total Duration:</strong> <span id="totalDuration">{{ $followUpTime->formatted_duration }}</span>
                                <br><small class="text-muted">At least one time component (hours or minutes) must be greater than 0</small>
                            </div>
                        </div>
                    </div>

                    <h5 class="mb-3 mt-4">Additional Settings</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label" for="order">Order <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('order') is-invalid @enderror"
                                        id="order" name="order" value="{{ old('order', $followUpTime->order) }}"
                                        min="1">
                                <small class="form-text text-muted">Sequence order for follow-up execution</small>
                                @error('order')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label>Status</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active"
                                            name="is_active" value="1" {{ old('is_active', $followUpTime->is_active) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">
                                        Active
                                    </label>
                                </div>
                                <small class="form-text text-muted">Only active follow-up times will be used</small>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror"
                                    id="description" name="description" rows="3"
                                    placeholder="Optional description of this follow-up time's purpose">{{ old('description', $followUpTime->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-content-save me-2"></i> Update Follow-up Time
                        </button>
                        <a href="{{ route('crm.follow-up-times.show', $followUpTime) }}" class="btn btn-info btn-sm">
                            <i class="mdi mdi-eye me-2"></i> View Details
                        </a>
                        <a href="{{ route('crm.follow-up-times.index') }}" class="btn btn-secondary btn-sm">
                            <i class="mdi mdi-arrow-left me-2"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card ">
            <div class="card-body">
            <div class="card border mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Current Details</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <tr>
                                <td><strong>Current Duration:</strong></td>
                                <td>{{ $followUpTime->formatted_duration }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Minutes:</strong></td>
                                <td>{{ number_format($followUpTime->total_minutes) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Order:</strong></td>
                                <td>{{ $followUpTime->order }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    @if($followUpTime->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-warning">Inactive</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Follow-ups Count:</strong></td>
                                <td>{{ $followUpTime->followUps()->count() }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card border mb-3">
                <div class="card-header">
                    <h5 class="card-title mb-0">Quick Time Presets</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(0, 10)">10 Minutes</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(0, 30)">30 Minutes</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(1, 0)">1 Hour</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(6, 0)">6 Hours</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(12, 0)">12 Hours</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(23, 0)">23 Hours</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(24, 0)">24 Hours</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(48, 0)">48 Hours</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(72, 0)">3 Days</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(168, 0)">1 Week</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(336, 0)">2 Weeks</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setTime(720, 0)">1 Month</button>
                    </div>
                </div>
            </div>

            @if($followUpTime->followUps()->count() > 0)
            <div class="card border">
                <div class="card-header">
                    <h5 class="card-title text-warning mb-0">
                        <i class="mdi mdi-alert-circle me-2"></i> Usage Warning
                    </h5>
                </div>
                <div class="card-body " >
                    <div class="alert alert-warning mb-0 ">
                        <strong>This follow-up time is currently being used by {{ $followUpTime->followUps()->count() }} follow-up(s).</strong>
                        <br><small>Changes to the duration will affect future follow-ups but not existing ones.</small>
                    </div>
                </div>
            </div>
            @endif
        </div>
        </div>
    </div>
</div>


<script>
    function setTime(hours, minutes) {
        document.getElementById('hours').value = hours;
        document.getElementById('minutes').value = minutes;
        updateTotalMinutes();
    }

    function updateTotalMinutes() {
        const hours = parseInt(document.getElementById('hours').value) || 0;
        const minutes = parseInt(document.getElementById('minutes').value) || 0;

        const totalMinutes = (hours * 60) + minutes;

        let display = [];
        if (hours > 0) display.push(hours + (hours === 1 ? ' hour' : ' hours'));
        if (minutes > 0) display.push(minutes + (minutes === 1 ? ' minute' : ' minutes'));

        const displayText = display.length > 0 ? display.join(', ') : '0 minutes';
        document.getElementById('totalDuration').textContent = displayText + ' (' + totalMinutes + ' total minutes)';
    }

    // Real-time validation for key field
    const keyInput = document.getElementById('key');
    const form = document.querySelector('form');

    keyInput.addEventListener('input', function() {
        const value = this.value;
        const regex = /^[a-z0-9_-]*$/;
        
        if (value && !regex.test(value)) {
            this.setCustomValidity('Only lowercase letters, numbers, hyphens, and underscores allowed. No spaces or uppercase letters.');
            this.classList.add('is-invalid');
        } else {
            this.setCustomValidity('');
            this.classList.remove('is-invalid');
        }
    });

    // Form submission validation
    form.addEventListener('submit', function(e) {
        const value = keyInput.value;
        const regex = /^[a-z0-9_-]+$/;
        
        if (!regex.test(value)) {
            e.preventDefault();
            keyInput.classList.add('is-invalid');
            keyInput.focus();
            
            // Show custom error message
            let errorDiv = keyInput.parentNode.querySelector('.invalid-feedback');
            if (!errorDiv) {
                errorDiv = document.createElement('div');
                errorDiv.className = 'invalid-feedback';
                keyInput.parentNode.appendChild(errorDiv);
            }
            errorDiv.style.display = 'block';
            errorDiv.textContent = 'Key must be lowercase letters, numbers, hyphens, or underscores only. No spaces or uppercase letters allowed.';
        }
    });

    // Initialize total minutes display
    updateTotalMinutes();
</script>
@endsection
