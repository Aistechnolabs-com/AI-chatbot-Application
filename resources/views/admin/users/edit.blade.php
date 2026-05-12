@extends('layouts.master')
@section('title', 'Edit User')

@push('css')
<style>
    @keyframes spin { to { transform: rotate(360deg); } }
    .company-option:hover, .dept-option:hover, .channel-option:hover { 
        border-color: #667eea !important; 
        background: #fff !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.15);
    }
    .company-option.selected, .dept-option.selected, .channel-option.selected {
        border-color: #667eea !important;
        background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%) !important;
    }
    .company-option.selected .custom-checkbox, .dept-option.selected .custom-checkbox, .channel-option.selected .custom-checkbox {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        border-color: transparent !important;
    }
    .company-option.selected .custom-checkbox i, .dept-option.selected .custom-checkbox i, .channel-option.selected .custom-checkbox i {
        opacity: 1 !important;
    }
    .avatar-sm { width: 40px; height: 40px; }
</style>
@endpush

@section('content')
<!-- Header Section -->
<div class="row align-items-center">
    <div class="col-md-6 mb-3">
        <h4 class="card-title mb-1">Edit User</h4>
        <p class="text-muted mb-0">Update user information and settings</p>
    </div>
    <div class="col-md-6 text-md-end mb-3">
        <a href="{{ route('crm.users.index') }}" class="btn btn-secondary btn-sm">
            <i class="mdi mdi-arrow-left me-2"></i> Back to Users
        </a>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">

                <!-- Edit User Form -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card border-0">
                            <div class="card-body">
                                <h5 class="card-title mb-4">
                                    <i class="mdi mdi-account-edit me-2 text-primary"></i>
                                    User Information
                                </h5>

                                @if($errors->any())
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <h6 class="alert-heading">Please fix the following errors:</h6>
                                        <ul class="mb-0">
                                            @foreach($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('crm.users.update', $user) }}">
                                    @csrf
                                    @method('PUT')

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
                                                    placeholder="Enter full name" value="{{ old('name', $user->name) }}" required>
                                                @error('name')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                                <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror"
                                                    placeholder="Enter username" value="{{ old('username', $user->username) }}" required>
                                                @error('username')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                                <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
                                                    placeholder="Enter email address" value="{{ old('email', $user->email) }}" required>
                                                @error('email')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="phone" class="form-label">Phone Number</label>
                                                <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror"
                                                    placeholder="e.g., +1 (555) 123-4567" value="{{ old('phone', $user->phone) }}"
                                                    pattern="[0-9+\-\s()]+"
                                                    title="Only numbers, plus (+), minus (-), spaces, and parentheses allowed">
                                                <small class="form-text text-muted">Only numbers, +, -, spaces, and parentheses allowed.</small>
                                                @error('phone')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                                                <select name="role" id="role" class="form-control @error('role') is-invalid @enderror" required>
                                                    <option value="">Select Role</option>
                                                    @foreach($roles as $role)
                                                        <option value="{{ $role->name }}" {{ old('role', $user->roles->first()->name ?? '') == $role->name ? 'selected' : '' }}>
                                                            {{ ucwords(str_replace('_', ' ', $role->name)) }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('role')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                                <select name="status" id="status" class="form-control @error('status') is-invalid @enderror" required>
                                                    <option value="">Select Status</option>
                                                    <option value="active" {{ old('status', $user->status) == 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="inactive" {{ old('status', $user->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                </select>
                                                @error('status')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Access Configuration Section (for all roles except super_admin) -->
                                    @php
                                        $currentRole = $user->roles->first()->name ?? '';
                                        $showAccessConfig = !in_array($currentRole, ['super_admin', '']);
                                        $userCompanyIds = $user->companies->pluck('id')->toArray();
                                        $userDeptIds = $user->departments->pluck('id')->toArray();
                                        $userChannelIds = $user->channels->pluck('id')->toArray();
                                    @endphp

                                    <div id="accessConfigSection" style="{{ $showAccessConfig ? '' : 'display: none;' }}">
                                        
                                        <!-- Current Access Summary -->
                                        @if($showAccessConfig && ($user->companies->count() > 0 || $user->departments->count() > 0 || $user->channels->count() > 0))
                                        <div style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border: 1px solid #a7f3d0; border-radius: 14px; padding: 16px 20px; margin-bottom: 20px; position: relative; overflow: hidden;">
                                            <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(180deg, #10b981 0%, #059669 100%);"></div>
                                            <div style="font-weight: 700; color: #065f46; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; font-size: 0.95rem;">
                                                <i class="mdi mdi-check-circle" style="font-size: 1.1rem;"></i>
                                                Current Access Summary
                                            </div>
                                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                                @foreach($user->companies as $company)
                                                    <span style="background: #fff; border: 1px solid #a7f3d0; color: #047857; padding: 5px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 500; display: inline-flex; align-items: center; gap: 5px;">
                                                        <i class="mdi mdi-office-building"></i> {{ $company->company_name }}
                                                    </span>
                                                @endforeach
                                                @foreach($user->departments as $dept)
                                                    <span style="background: #fff; border: 1px solid #a7f3d0; color: #047857; padding: 5px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 500; display: inline-flex; align-items: center; gap: 5px;">
                                                        <i class="mdi mdi-domain"></i> {{ $dept->department_name }}
                                                    </span>
                                                @endforeach
                                                @foreach($user->channels->take(3) as $channel)
                                                    <span style="background: #fff; border: 1px solid #a7f3d0; color: #047857; padding: 5px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 500; display: inline-flex; align-items: center; gap: 5px;">
                                                        <i class="mdi mdi-forum"></i> {{ $channel->name }}
                                                    </span>
                                                @endforeach
                                                @if($user->channels->count() > 3)
                                                    <span style="background: #047857; color: #fff; padding: 5px 10px; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">
                                                        +{{ $user->channels->count() - 3 }} more
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        @endif

                                        <div style="background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 8px 32px rgba(16, 185, 129, 0.15), 0 3px 10px rgba(0,0,0,0.05); margin-bottom: 24px;">
                                            <!-- Header -->
                                            <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 22px 24px; position: relative; overflow: hidden;">
                                                <div style="position: absolute; top: -60%; right: -15%; width: 300px; height: 300px; background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%); border-radius: 50%;"></div>
                                                <div style="display: flex; align-items: center; gap: 14px; position: relative; z-index: 1;">
                                                    <div style="width: 46px; height: 46px; background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 16px rgba(0,0,0,0.15);">
                                                        <i class="mdi mdi-shield-key" style="font-size: 1.3rem; color: #fff;"></i>
                                                    </div>
                                                    <div>
                                                        <h5 style="margin: 0; font-weight: 700; font-size: 1.15rem; color: #fff; letter-spacing: -0.02em;">Access Configuration</h5>
                                                        <p style="margin: 3px 0 0 0; color: rgba(255,255,255,0.85); font-size: 0.85rem;">Modify what this user can access</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Info Alert -->
                                            <div style="margin: 14px 20px 0 20px; padding: 10px 14px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-radius: 8px; border-left: 3px solid #f59e0b;">
                                                <div style="display: flex; align-items: flex-start; gap: 8px;">
                                                    <i class="mdi mdi-information" style="color: #b45309; font-size: 1rem; margin-top: 1px;"></i>
                                                    <div>
                                                        <p style="margin: 0; font-weight: 600; color: #92400e; font-size: 0.8rem;">Limited to Your Access</p>
                                                        <p style="margin: 2px 0 0 0; color: #a16207; font-size: 0.75rem;">Only showing companies, departments, and channels you have access to.</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Body -->
                                            <div style="padding: 24px; background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);">
                                                
                                                <!-- Step Progress Indicator -->
                                                <div style="background: #fff; border-radius: 14px; padding: 18px 24px; margin-bottom: 20px; box-shadow: 0 3px 12px rgba(0,0,0,0.04); border: 1px solid #e2e8f0;">
                                                    <div style="display: flex; align-items: center; justify-content: space-between; position: relative;">
                                                        <div style="position: absolute; top: 18px; left: 65px; right: 65px; height: 3px; background: #e2e8f0; border-radius: 2px; z-index: 0;"></div>
                                                        <div id="stepProgressLine" style="position: absolute; top: 18px; left: 65px; height: 3px; background: linear-gradient(90deg, #10b981 0%, #059669 100%); border-radius: 2px; z-index: 1; width: {{ count($userCompanyIds) > 0 ? (count($userDeptIds) > 0 ? (count($userChannelIds) > 0 ? '100%' : '66%') : '33%') : '0%' }}; transition: width 0.5s ease;"></div>
                                                        
                                                        <div id="step1" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                                            <div class="step-num" style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.95rem; box-shadow: 0 5px 16px rgba(16, 185, 129, 0.4); border: 3px solid #fff; transition: all 0.4s ease;">
                                                                @if(count($userCompanyIds) > 0)<i class="mdi mdi-check" style="font-size: 1.1rem;"></i>@else<span>1</span>@endif
                                                            </div>
                                                            <span style="margin-top: 6px; font-weight: 700; font-size: 0.8rem; color: #10b981;">Companies</span>
                                                        </div>
                                                        
                                                        <div id="step2" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                                            <div class="step-num" style="width: 40px; height: 40px; border-radius: 50%; background: {{ count($userCompanyIds) > 0 ? 'linear-gradient(135deg, #10b981 0%, #059669 100%)' : '#fff' }}; color: {{ count($userCompanyIds) > 0 ? '#fff' : '#94a3b8' }}; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.95rem; box-shadow: 0 {{ count($userCompanyIds) > 0 ? '5' : '3' }}px {{ count($userCompanyIds) > 0 ? '16' : '10' }}px rgba({{ count($userCompanyIds) > 0 ? '16, 185, 129, 0.4' : '0,0,0,0.08' }}); border: 3px solid {{ count($userCompanyIds) > 0 ? '#fff' : '#e2e8f0' }}; transition: all 0.4s ease;">
                                                                @if(count($userDeptIds) > 0)<i class="mdi mdi-check" style="font-size: 1.1rem;"></i>@else<span>2</span>@endif
                                                            </div>
                                                            <span style="margin-top: 6px; font-weight: {{ count($userCompanyIds) > 0 ? '700' : '600' }}; font-size: 0.8rem; color: {{ count($userCompanyIds) > 0 ? '#10b981' : '#94a3b8' }};">Departments</span>
                                                        </div>
                                                        
                                                        <div id="step3" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                                            <div class="step-num" style="width: 40px; height: 40px; border-radius: 50%; background: {{ count($userDeptIds) > 0 ? 'linear-gradient(135deg, #10b981 0%, #059669 100%)' : '#fff' }}; color: {{ count($userDeptIds) > 0 ? '#fff' : '#94a3b8' }}; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.95rem; box-shadow: 0 {{ count($userDeptIds) > 0 ? '5' : '3' }}px {{ count($userDeptIds) > 0 ? '16' : '10' }}px rgba({{ count($userDeptIds) > 0 ? '16, 185, 129, 0.4' : '0,0,0,0.08' }}); border: 3px solid {{ count($userDeptIds) > 0 ? '#fff' : '#e2e8f0' }}; transition: all 0.4s ease;">
                                                                @if(count($userChannelIds) > 0)<i class="mdi mdi-check" style="font-size: 1.1rem;"></i>@else<span>3</span>@endif
                                                            </div>
                                                            <span style="margin-top: 6px; font-weight: {{ count($userDeptIds) > 0 ? '700' : '600' }}; font-size: 0.8rem; color: {{ count($userDeptIds) > 0 ? '#10b981' : '#94a3b8' }};">Channels</span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Companies Selection Card -->
                                                <div id="companyCard" style="background: #fff; border-radius: 14px; padding: 20px; margin-bottom: 14px; border: 2px solid #10b981; box-shadow: 0 5px 16px rgba(16, 185, 129, 0.12); position: relative; overflow: hidden; transition: all 0.3s ease;">
                                                    <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);"></div>
                                                    
                                                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                                                        <div style="width: 40px; height: 40px; border-radius: 10px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(59, 130, 246, 0.35);">
                                                            <i class="mdi mdi-office-building" style="font-size: 1.1rem; color: #fff;"></i>
                                                        </div>
                                                        <div style="flex: 1;">
                                                            <h6 style="margin: 0; font-weight: 700; font-size: 0.95rem; color: #1e293b;">Select Companies <span style="color: #ef4444;">*</span></h6>
                                                            <p style="margin: 1px 0 0 0; font-size: 0.75rem; color: #64748b;">Choose one or more companies</p>
                                                        </div>
                                                        <div id="companyBadge" style="background: {{ count($userCompanyIds) > 0 ? 'linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%)' : 'linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%)' }}; color: {{ count($userCompanyIds) > 0 ? '#166534' : '#64748b' }}; padding: 5px 10px; border-radius: 16px; font-size: 0.75rem; font-weight: 600; display: flex; align-items: center; gap: 5px;">
                                                            <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ count($userCompanyIds) > 0 ? '#22c55e' : '#94a3b8' }};"></span>
                                                            <span class="badge-text">{{ count($userCompanyIds) }} selected</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <select class="form-select" id="company_ids" name="company_ids[]" multiple style="display: none;">
                                                        @foreach($companies as $company)
                                                            <option value="{{ $company->id }}" {{ in_array($company->id, $userCompanyIds) ? 'selected' : '' }}>{{ $company->company_name }}</option>
                                                        @endforeach
                                                    </select>
                                                    
                                                    <div id="companyGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 8px;">
                                                        @foreach($companies as $company)
                                                        <label class="company-option {{ in_array($company->id, $userCompanyIds) ? 'selected' : '' }}" data-value="{{ $company->id }}" style="display: flex; align-items: center; gap: 8px; padding: 10px 12px; background: {{ in_array($company->id, $userCompanyIds) ? 'linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%)' : '#f8fafc' }}; border: 2px solid {{ in_array($company->id, $userCompanyIds) ? '#667eea' : '#e2e8f0' }}; border-radius: 8px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                                            <div class="custom-checkbox" style="width: 20px; height: 20px; border-radius: 5px; border: 2px solid {{ in_array($company->id, $userCompanyIds) ? 'transparent' : '#cbd5e1' }}; background: {{ in_array($company->id, $userCompanyIds) ? 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)' : 'transparent' }}; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                                <i class="mdi mdi-check" style="color: #fff; font-size: 12px; opacity: {{ in_array($company->id, $userCompanyIds) ? '1' : '0' }}; transition: opacity 0.2s ease;"></i>
                                                            </div>
                                                            <span style="font-weight: 600; color: #334155; font-size: 0.85rem;">{{ $company->company_name }}</span>
                                                        </label>
                                                        @endforeach
                                                    </div>
                                                    @error('company_ids')
                                                        <div style="color: #ef4444; font-size: 0.8rem; margin-top: 8px;">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <!-- Departments Selection Card -->
                                                <div id="departmentCard" style="background: #fff; border-radius: 14px; padding: 20px; margin-bottom: 14px; border: 2px solid {{ count($userCompanyIds) > 0 ? '#8b5cf6' : '#e2e8f0' }}; position: relative; overflow: hidden; opacity: {{ count($userCompanyIds) > 0 ? '1' : '0.6' }}; pointer-events: {{ count($userCompanyIds) > 0 ? 'auto' : 'none' }}; transition: all 0.3s ease;">
                                                    <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: {{ count($userCompanyIds) > 0 ? 'linear-gradient(180deg, #8b5cf6 0%, #6d28d9 100%)' : '#cbd5e1' }};"></div>
                                                    
                                                    <div id="deptLoading" style="display: none; position: absolute; inset: 0; background: rgba(255,255,255,0.92); backdrop-filter: blur(4px); z-index: 10; justify-content: center; align-items: center; flex-direction: column; gap: 8px; border-radius: 12px;">
                                                        <div style="width: 32px; height: 32px; border: 3px solid #e2e8f0; border-top-color: #8b5cf6; border-radius: 50%; animation: spin 0.7s linear infinite;"></div>
                                                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 500;">Loading departments...</span>
                                                    </div>
                                                    
                                                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                                                        <div style="width: 40px; height: 40px; border-radius: 10px; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(139, 92, 246, 0.35);">
                                                            <i class="mdi mdi-domain" style="font-size: 1.1rem; color: #fff;"></i>
                                                        </div>
                                                        <div style="flex: 1;">
                                                            <h6 style="margin: 0; font-weight: 700; font-size: 0.95rem; color: #1e293b;">Select Departments <span style="color: #ef4444;">*</span></h6>
                                                            <p style="margin: 1px 0 0 0; font-size: 0.75rem; color: #64748b;">Choose from selected companies</p>
                                                        </div>
                                                        <div id="deptBadge" style="background: {{ count($userDeptIds) > 0 ? 'linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%)' : 'linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%)' }}; color: {{ count($userDeptIds) > 0 ? '#166534' : '#64748b' }}; padding: 5px 10px; border-radius: 16px; font-size: 0.75rem; font-weight: 600; display: flex; align-items: center; gap: 5px;">
                                                            <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ count($userDeptIds) > 0 ? '#22c55e' : '#94a3b8' }};"></span>
                                                            <span class="badge-text">{{ count($userDeptIds) }} selected</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <select class="form-select" id="department_ids" name="department_ids[]" multiple style="display: none;">
                                                        @foreach($departments as $dept)
                                                            <option value="{{ $dept->id }}" data-company="{{ $dept->company_id }}" {{ in_array($dept->id, $userDeptIds) ? 'selected' : '' }}>{{ $dept->department_name }} ({{ $dept->company->company_name ?? 'N/A' }})</option>
                                                        @endforeach
                                                    </select>
                                                    
                                                    <div id="deptGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px;">
                                                        @foreach($departments as $dept)
                                                        <label class="dept-option {{ in_array($dept->id, $userDeptIds) ? 'selected' : '' }}" data-value="{{ $dept->id }}" data-company="{{ $dept->company_id }}" style="display: {{ in_array($dept->company_id, $userCompanyIds) ? 'flex' : 'none' }}; align-items: center; gap: 8px; padding: 10px 12px; background: {{ in_array($dept->id, $userDeptIds) ? 'linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%)' : '#f8fafc' }}; border: 2px solid {{ in_array($dept->id, $userDeptIds) ? '#667eea' : '#e2e8f0' }}; border-radius: 8px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                                            <div class="custom-checkbox" style="width: 20px; height: 20px; border-radius: 5px; border: 2px solid {{ in_array($dept->id, $userDeptIds) ? 'transparent' : '#cbd5e1' }}; background: {{ in_array($dept->id, $userDeptIds) ? 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)' : 'transparent' }}; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                                <i class="mdi mdi-check" style="color: #fff; font-size: 12px; opacity: {{ in_array($dept->id, $userDeptIds) ? '1' : '0' }}; transition: opacity 0.2s ease;"></i>
                                                            </div>
                                                            <div style="flex: 1; min-width: 0;">
                                                                <span style="font-weight: 600; color: #334155; font-size: 0.85rem; display: block;">{{ $dept->department_name }}</span>
                                                                <span style="font-size: 0.7rem; color: #94a3b8;">{{ $dept->company->company_name ?? 'N/A' }}</span>
                                                            </div>
                                                        </label>
                                                        @endforeach
                                                    </div>
                                                    
                                                    <div id="deptEmptyState" style="display: none; text-align: center; padding: 24px 12px;">
                                                        <div style="width: 50px; height: 50px; margin: 0 auto 10px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                            <i class="mdi mdi-arrow-up-circle-outline" style="font-size: 1.4rem; color: #94a3b8;"></i>
                                                        </div>
                                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 3px 0; font-size: 0.85rem;">Waiting for Selection</p>
                                                        <p style="color: #94a3b8; font-size: 0.8rem; margin: 0;">Select companies first</p>
                                                    </div>
                                                    @error('department_ids')
                                                        <div style="color: #ef4444; font-size: 0.8rem; margin-top: 8px;">{{ $message }}</div>
                                                    @enderror
                                                </div>

                                                <!-- Channels Selection Card -->
                                                <div id="channelCard" style="background: #fff; border-radius: 14px; padding: 20px; border: 2px solid {{ count($userDeptIds) > 0 ? '#10b981' : '#e2e8f0' }}; position: relative; overflow: hidden; opacity: {{ count($userDeptIds) > 0 ? '1' : '0.6' }}; pointer-events: {{ count($userDeptIds) > 0 ? 'auto' : 'none' }}; transition: all 0.3s ease;">
                                                    <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: {{ count($userDeptIds) > 0 ? 'linear-gradient(180deg, #10b981 0%, #059669 100%)' : '#cbd5e1' }};"></div>
                                                    
                                                    <div id="channelLoading" style="display: none; position: absolute; inset: 0; background: rgba(255,255,255,0.92); backdrop-filter: blur(4px); z-index: 10; justify-content: center; align-items: center; flex-direction: column; gap: 8px; border-radius: 12px;">
                                                        <div style="width: 32px; height: 32px; border: 3px solid #e2e8f0; border-top-color: #10b981; border-radius: 50%; animation: spin 0.7s linear infinite;"></div>
                                                        <span style="font-size: 0.8rem; color: #64748b; font-weight: 500;">Loading channels...</span>
                                                    </div>
                                                    
                                                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 16px;">
                                                        <div style="width: 40px; height: 40px; border-radius: 10px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(16, 185, 129, 0.35);">
                                                            <i class="mdi mdi-forum" style="font-size: 1.1rem; color: #fff;"></i>
                                                        </div>
                                                        <div style="flex: 1;">
                                                            <h6 style="margin: 0; font-weight: 700; font-size: 0.95rem; color: #1e293b;">Select Channels</h6>
                                                            <p style="margin: 1px 0 0 0; font-size: 0.75rem; color: #64748b;">Choose communication channels</p>
                                                        </div>
                                                        <div id="channelBadge" style="background: {{ count($userChannelIds) > 0 ? 'linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%)' : 'linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%)' }}; color: {{ count($userChannelIds) > 0 ? '#166534' : '#64748b' }}; padding: 5px 10px; border-radius: 16px; font-size: 0.75rem; font-weight: 600; display: flex; align-items: center; gap: 5px;">
                                                            <span style="width: 7px; height: 7px; border-radius: 50%; background: {{ count($userChannelIds) > 0 ? '#22c55e' : '#94a3b8' }};"></span>
                                                            <span class="badge-text">{{ count($userChannelIds) }} selected</span>
                                                        </div>
                                                    </div>
                                                    
                                                    <select class="form-select" id="channel_ids" name="channel_ids[]" multiple style="display: none;">
                                                        @foreach($availableChannels as $channel)
                                                            <option value="{{ $channel->id }}" {{ in_array($channel->id, $userChannelIds) ? 'selected' : '' }}>{{ $channel->name }} [{{ ucfirst($channel->type) }}]</option>
                                                        @endforeach
                                                    </select>
                                                    
                                                    <div id="channelGrid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 8px;">
                                                        @foreach($availableChannels as $channel)
                                                        @php
                                                            $typeIcon = match($channel->type) {
                                                                'whatsapp', 'whatsapp_direct' => 'mdi-whatsapp',
                                                                'email' => 'mdi-email',
                                                                'sms' => 'mdi-message-text',
                                                                'telegram' => 'mdi-telegram',
                                                                'facebook' => 'mdi-facebook-messenger',
                                                                'website' => 'mdi-web',
                                                                default => 'mdi-forum'
                                                            };
                                                            $typeColor = match($channel->type) {
                                                                'whatsapp', 'whatsapp_direct' => 'linear-gradient(135deg, #25D366 0%, #128C7E 100%)',
                                                                'email' => 'linear-gradient(135deg, #EA4335 0%, #C5221F 100%)',
                                                                'sms' => 'linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%)',
                                                                'telegram' => 'linear-gradient(135deg, #0088CC 0%, #006699 100%)',
                                                                'facebook' => 'linear-gradient(135deg, #0084FF 0%, #0066CC 100%)',
                                                                'website' => 'linear-gradient(135deg, #6366F1 0%, #4F46E5 100%)',
                                                                default => 'linear-gradient(135deg, #64748B 0%, #475569 100%)'
                                                            };
                                                            $isSelected = in_array($channel->id, $userChannelIds);
                                                            // Get department IDs for this channel
                                                            $channelDeptIds = $channel->departments->pluck('id')->toArray();
                                                        @endphp
                                                        <label class="channel-option {{ $isSelected ? 'selected' : '' }}" data-value="{{ $channel->id }}" data-departments="{{ implode(',', $channelDeptIds) }}" style="display: none; align-items: center; gap: 8px; padding: 10px 12px; background: {{ $isSelected ? 'linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%)' : '#f8fafc' }}; border: 2px solid {{ $isSelected ? '#667eea' : '#e2e8f0' }}; border-radius: 8px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                                            <div class="custom-checkbox" style="width: 20px; height: 20px; border-radius: 5px; border: 2px solid {{ $isSelected ? 'transparent' : '#cbd5e1' }}; background: {{ $isSelected ? 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)' : 'transparent' }}; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                                <i class="mdi mdi-check" style="color: #fff; font-size: 12px; opacity: {{ $isSelected ? '1' : '0' }}; transition: opacity 0.2s ease;"></i>
                                                            </div>
                                                            <div style="width: 26px; height: 26px; border-radius: 6px; background: {{ $typeColor }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                                <i class="mdi {{ $typeIcon }}" style="color: #fff; font-size: 0.85rem;"></i>
                                                            </div>
                                                            <div style="flex: 1; min-width: 0;">
                                                                <span style="font-weight: 600; color: #334155; font-size: 0.85rem; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $channel->name }}</span>
                                                                <span style="font-size: 0.7rem; color: #94a3b8;">{{ ucfirst($channel->type) }}{{ $channel->short_code ? ' • ' . $channel->short_code : '' }}</span>
                                                            </div>
                                                        </label>
                                                        @endforeach
                                                    </div>
                                                    
                                                    <div id="channelEmptyState" style="text-align: center; padding: 24px 12px; display: {{ count($userDeptIds) > 0 && count($availableChannels) > 0 ? 'none' : (count($userDeptIds) > 0 ? 'block' : 'none') }};">
                                                        <div style="width: 50px; height: 50px; margin: 0 auto 10px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                                            <i class="mdi mdi-forum-outline" style="font-size: 1.4rem; color: #94a3b8;"></i>
                                                        </div>
                                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 3px 0; font-size: 0.85rem;">No Channels</p>
                                                        <p style="color: #94a3b8; font-size: 0.8rem; margin: 0;">You have no channels to assign</p>
                                                    </div>
                                                    @error('channel_ids')
                                                        <div style="color: #ef4444; font-size: 0.8rem; margin-top: 8px;">{{ $message }}</div>
                                                    @enderror
                                                </div>
                                                
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end gap-2 flex-wrap mt-4">
                                        <a href="{{ route('crm.users.index') }}" class="btn btn-outline-secondary">
                                            <i class="mdi mdi-close me-2"></i> Cancel
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="mdi mdi-content-save me-2"></i> Update User
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Set Password Section -->
                        <div class="card border-0 mt-4">
                            <div class="card-body">
                                <h5 class="card-title mb-4">
                                    <i class="mdi mdi-key me-2 text-warning"></i>
                                    Set New Password
                                </h5>
                                <form method="POST" action="{{ route('crm.users.set-password', $user) }}">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                                                <div class="password-wrapper">
                                                    <input type="password" id="new_password" name="password" class="form-control @error('password') is-invalid @enderror"
                                                        placeholder="Enter new password" required>
                                                    <button type="button" class="password-toggle" id="toggleNewPassword" title="Show/Hide Password">
                                                        <i class="mdi mdi-eye-outline" id="toggleNewPasswordIcon"></i>
                                                    </button>
                                                </div>
                                                @error('password')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                                <div class="password-wrapper">
                                                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control"
                                                        placeholder="Confirm new password" required>
                                                    <button type="button" class="password-toggle" id="togglePasswordConfirmation" title="Show/Hide Password">
                                                        <i class="mdi mdi-eye-outline" id="togglePasswordConfirmationIcon"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-end">
                                        <button type="submit" class="btn btn-warning">
                                            <i class="mdi mdi-key-change me-2"></i> Set Password
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- User Info Card -->
                        <div class="card border-0 bg-light mb-4">
                            <div class="card-body">
                                <h6 class="card-title mb-3">
                                    <i class="mdi mdi-account me-2 text-info"></i>
                                    User Information
                                </h6>
                                <div class="mb-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <div class="avatar-sm me-3">
                                            <div class="avatar-title bg-primary rounded-circle">
                                                <i class="mdi mdi-account text-white"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <h6 class="mb-0">{{ $user->name }}</h6>
                                            <small class="text-muted">{{ $user->username }}</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <div class="mb-2">
                                        <strong>Email:</strong><br>
                                        <span class="text-muted">{{ $user->email }}</span>
                                    </div>
                                    @if($user->phone)
                                    <div class="mb-2">
                                        <strong>Phone:</strong><br>
                                        <span class="text-muted">{{ $user->phone }}</span>
                                    </div>
                                    @endif
                                    <div class="mb-2">
                                        <strong>Role:</strong><br>
                                        @php
                                            $currentUserRole = $user->roles->first();
                                        @endphp
                                        @if($user->hasRole('super_admin'))
                                            <span class="badge bg-primary">Super Admin</span>
                                        @elseif($user->hasRole('admin'))
                                            <span class="badge bg-danger">Admin</span>
                                        @elseif($user->hasRole('agent'))
                                            <span class="badge bg-success">Agent</span>
                                        @elseif($currentUserRole)
                                            <span class="badge bg-info">{{ ucwords(str_replace('_', ' ', $currentUserRole->name)) }}</span>
                                        @else
                                            <span class="badge bg-warning">No Role</span>
                                        @endif
                                    </div>
                                    <div class="mb-2">
                                        <strong>Status:</strong><br>
                                        @if($user->status == 'active')
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-warning">Inactive</span>
                                        @endif
                                    </div>
                                    <div class="mb-2">
                                        <strong>Created:</strong><br>
                                        <span class="text-muted">{{ $user->created_at->format('M d, Y H:i') }}</span>
                                    </div>
                                    @if($user->last_login_at)
                                    <div class="mb-2">
                                        <strong>Last Login:</strong><br>
                                        <span class="text-muted">{{ $user->last_login_at->format('M d, Y H:i') }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card border-0 bg-light">
                            <div class="card-body">
                                <h6 class="card-title mb-3">
                                    <i class="mdi mdi-lightning-bolt me-2 text-warning"></i>
                                    Quick Actions
                                </h6>
                                <div class="d-grid gap-2">
                                    <a href="{{ route('crm.users.show', $user) }}" class="btn btn-outline-info">
                                        <i class="mdi mdi-eye me-2"></i> View Details
                                    </a>
                                    @if($user->status == 'active')
                                    <form action="{{ route('crm.users.toggle-status', $user) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-outline-warning btn w-100">
                                            <i class="mdi mdi-pause me-2"></i> Deactivate User
                                        </button>
                                    </form>
                                    @else
                                    <form action="{{ route('crm.users.toggle-status', $user) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-outline-success btn w-100">
                                            <i class="mdi mdi-play me-2"></i> Activate User
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    
    // Badge update helper
    function updateBadge(badgeId, count) {
        const badge = $(badgeId);
        badge.find('.badge-text').text(count + ' selected');
        if (count > 0) {
            badge.css({
                'background': 'linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%)',
                'color': '#166534'
            });
            badge.find('span:first').css('background', '#22c55e');
        } else {
            badge.css({
                'background': 'linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%)',
                'color': '#64748b'
            });
            badge.find('span:first').css('background', '#94a3b8');
        }
    }

    // Visual state update helper
    function updateOptionVisualState(element, isSelected) {
        const $el = $(element);
        const $checkbox = $el.find('.custom-checkbox');
        const $checkIcon = $checkbox.find('i');
        
        if (isSelected) {
            $el.css({
                'background': 'linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%)',
                'border-color': '#667eea'
            });
            $checkbox.css({
                'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'border-color': 'transparent'
            });
            $checkIcon.css('opacity', '1');
        } else {
            $el.css({
                'background': '#f8fafc',
                'border-color': '#e2e8f0'
            });
            $checkbox.css({
                'background': 'transparent',
                'border-color': '#cbd5e1'
            });
            $checkIcon.css('opacity', '0');
        }
    }

    // Update step indicators
    function updateSteps() {
        const companyCount = $('#company_ids').val() ? $('#company_ids').val().length : 0;
        const deptCount = $('#department_ids').val() ? $('#department_ids').val().length : 0;
        const channelCount = $('#channel_ids').val() ? $('#channel_ids').val().length : 0;
        
        let progress = 0;
        
        // Reset all steps
        $('#step1, #step2, #step3').each(function(index) {
            $(this).find('.step-num').css({
                'background': '#fff',
                'color': '#94a3b8',
                'border-color': '#e2e8f0',
                'box-shadow': '0 3px 10px rgba(0,0,0,0.08)'
            }).html('<span>' + (index + 1) + '</span>');
            $(this).find('span:last').css({ 'color': '#94a3b8', 'font-weight': '600' });
        });

        // Step 1 active by default
        $('#step1 .step-num').css({
            'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
            'color': '#fff',
            'border-color': 'transparent',
            'box-shadow': '0 5px 16px rgba(16, 185, 129, 0.4)'
        }).html('<span>1</span>');
        $('#step1 span:last').css({ 'color': '#10b981', 'font-weight': '700' });

        if (companyCount > 0) {
            $('#step1 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.1rem;"></i>');
            $('#step2 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 5px 16px rgba(16, 185, 129, 0.4)'
            }).html('<span>2</span>');
            $('#step2 span:last').css({ 'color': '#10b981', 'font-weight': '700' });
            progress = 33;
        }

        if (deptCount > 0) {
            $('#step2 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.1rem;"></i>');
            $('#step3 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 5px 16px rgba(16, 185, 129, 0.4)'
            }).html('<span>3</span>');
            $('#step3 span:last').css({ 'color': '#10b981', 'font-weight': '700' });
            progress = 66;
        }

        if (channelCount > 0) {
            $('#step3 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.1rem;"></i>');
            progress = 100;
        }
        
        $('#stepProgressLine').css('width', progress + '%');
    }

    // Show/hide access config section based on role (show for all roles except super_admin)
    $('#role').on('change', function() {
        const role = $(this).val();
        // Show access config for all roles except super_admin
        if (role && role !== 'super_admin') {
            $('#accessConfigSection').slideDown();
        } else {
            $('#accessConfigSection').slideUp();
        }
    });

    // Store user channel IDs for preselection
    const userChannelIds = @json($userChannelIds);

    // Company selection
    $('#companyGrid').on('click', '.company-option', function() {
        $(this).toggleClass('selected');
        const isSelected = $(this).hasClass('selected');
        updateOptionVisualState(this, isSelected);
        
        const selectedValues = [];
        $('#companyGrid .company-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });
        
        $('#company_ids').val(selectedValues);
        updateBadge('#companyBadge', selectedValues.length);
        updateSteps();
        
        filterDepartments(selectedValues);
    });

    function filterDepartments(companyIds) {
        let visibleCount = 0;
        
        if (companyIds.length === 0) {
            $('#deptGrid .dept-option').each(function() {
                $(this).hide().removeClass('selected');
                updateOptionVisualState(this, false);
            });
            $('#departmentCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'border-color': '#e2e8f0' });
            $('#departmentCard > div:first').css('background', '#cbd5e1');
            $('#deptEmptyState').show();
        } else {
            $('#deptGrid .dept-option').each(function() {
                const deptCompanyId = $(this).data('company');
                if (companyIds.includes(deptCompanyId)) {
                    $(this).show();
                    visibleCount++;
                } else {
                    $(this).hide().removeClass('selected');
                    updateOptionVisualState(this, false);
                }
            });
            
            if (visibleCount > 0) {
                $('#departmentCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'border-color': '#8b5cf6' });
                $('#departmentCard > div:first').css('background', 'linear-gradient(180deg, #8b5cf6 0%, #6d28d9 100%)');
                $('#deptEmptyState').hide();
            } else {
                $('#departmentCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'border-color': '#e2e8f0' });
                $('#deptEmptyState').show();
            }
        }
        
        syncDepartmentSelection();
    }

    function syncDepartmentSelection() {
        const selectedValues = [];
        $('#deptGrid .dept-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });
        $('#department_ids').val(selectedValues);
        updateBadge('#deptBadge', selectedValues.length);
        
        filterChannelsByDepartments(selectedValues);
    }

    // Department selection
    $(document).on('click', '.dept-option', function() {
        $(this).toggleClass('selected');
        const isSelected = $(this).hasClass('selected');
        updateOptionVisualState(this, isSelected);
        
        const selectedValues = [];
        $('#deptGrid .dept-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });
        
        $('#department_ids').val(selectedValues);
        updateBadge('#deptBadge', selectedValues.length);
        updateSteps();
        
        filterChannelsByDepartments(selectedValues);
    });

    // Filter channels based on selected departments
    function filterChannelsByDepartments(departmentIds) {
        // Hide all channels first and deselect hidden ones
        $('#channelGrid .channel-option').each(function() {
            $(this).hide();
            // Keep selection only if it will be visible
        });
        
        if (departmentIds && departmentIds.length > 0) {
            // Show channels that belong to selected departments
            let visibleCount = 0;
            $('#channelGrid .channel-option').each(function() {
                const channelDepts = $(this).data('departments');
                // Parse channel's department IDs
                let channelDeptIds = [];
                if (channelDepts) {
                    channelDeptIds = String(channelDepts).split(',').map(id => parseInt(id.trim())).filter(id => !isNaN(id));
                }
                
                // Check if any of the channel's departments match the selected departments
                const hasMatchingDept = departmentIds.some(deptId => channelDeptIds.includes(deptId));
                
                if (hasMatchingDept) {
                    $(this).css('display', 'flex').show();
                    visibleCount++;
                } else {
                    // Deselect channels that are no longer visible
                    if ($(this).hasClass('selected')) {
                        $(this).removeClass('selected');
                        updateOptionVisualState(this, false);
                    }
                }
            });
            
            // Update hidden select to match visible selections
            const selectedValues = [];
            $('#channelGrid .channel-option.selected').each(function() {
                selectedValues.push($(this).data('value'));
            });
            $('#channel_ids option').prop('selected', false);
            selectedValues.forEach(function(val) {
                $('#channel_ids option[value="' + val + '"]').prop('selected', true);
            });
            
            if (visibleCount > 0) {
                $('#channelGrid').css('display', 'grid');
                $('#channelEmptyState').hide();
                $('#channelCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'border-color': '#10b981' });
                $('#channelCard > div:first').css('background', 'linear-gradient(180deg, #10b981 0%, #059669 100%)');
                updateBadge('#channelBadge', selectedValues.length);
            } else {
                $('#channelGrid').hide();
                $('#channelEmptyState').show().html(`
                    <div style="width: 50px; height: 50px; margin: 0 auto 10px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="mdi mdi-alert-circle-outline" style="font-size: 1.4rem; color: #ef4444;"></i>
                    </div>
                    <p style="font-weight: 600; color: #ef4444; margin: 0 0 3px 0; font-size: 0.85rem;">No Channels Available</p>
                    <p style="color: #94a3b8; font-size: 0.8rem; margin: 0;">No channels are assigned to the selected departments</p>
                `);
                $('#channelCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'border-color': '#10b981' });
                updateBadge('#channelBadge', 0);
            }
        } else {
            // No departments selected - disable channel card
            $('#channelGrid').hide();
            $('#channelEmptyState').show().html(`
                <div style="width: 50px; height: 50px; margin: 0 auto 10px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="mdi mdi-forum-outline" style="font-size: 1.4rem; color: #94a3b8;"></i>
                </div>
                <p style="font-weight: 600; color: #64748b; margin: 0 0 3px 0; font-size: 0.85rem;">Waiting for Selection</p>
                <p style="color: #94a3b8; font-size: 0.8rem; margin: 0;">Select departments first</p>
            `);
            $('#channelCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'border-color': '#e2e8f0' });
            $('#channelCard > div:first').css('background', '#cbd5e1');
            updateBadge('#channelBadge', 0);
        }
        
        updateSteps();
    }

    // Channel selection
    $(document).on('click', '#channelGrid .channel-option', function() {
        $(this).toggleClass('selected');
        const isSelected = $(this).hasClass('selected');
        updateOptionVisualState(this, isSelected);
        
        const selectedValues = [];
        $('#channelGrid .channel-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });
        
        // Update hidden select properly
        $('#channel_ids option').prop('selected', false);
        selectedValues.forEach(function(val) {
            $('#channel_ids option[value="' + val + '"]').prop('selected', true);
        });
        
        updateBadge('#channelBadge', selectedValues.length);
        updateSteps();
    });

    function getChannelIcon(type) {
        const icons = {
            'whatsapp': 'mdi-whatsapp',
            'whatsapp_direct': 'mdi-whatsapp',
            'email': 'mdi-email',
            'sms': 'mdi-message-text',
            'telegram': 'mdi-telegram',
            'facebook': 'mdi-facebook-messenger',
            'website': 'mdi-web',
            'api': 'mdi-api'
        };
        return icons[type] || 'mdi-forum';
    }
    
    function getChannelColor(type) {
        const colors = {
            'whatsapp': 'linear-gradient(135deg, #25D366 0%, #128C7E 100%)',
            'whatsapp_direct': 'linear-gradient(135deg, #25D366 0%, #128C7E 100%)',
            'email': 'linear-gradient(135deg, #EA4335 0%, #C5221F 100%)',
            'sms': 'linear-gradient(135deg, #3B82F6 0%, #1D4ED8 100%)',
            'telegram': 'linear-gradient(135deg, #0088CC 0%, #006699 100%)',
            'facebook': 'linear-gradient(135deg, #0084FF 0%, #0066CC 100%)',
            'website': 'linear-gradient(135deg, #6366F1 0%, #4F46E5 100%)',
            'api': 'linear-gradient(135deg, #8B5CF6 0%, #7C3AED 100%)'
        };
        return colors[type] || 'linear-gradient(135deg, #64748B 0%, #475569 100%)';
    }

    // Initial load: Filter channels for pre-selected departments
    const initialDeptIds = [];
    $('#deptGrid .dept-option.selected').each(function() {
        initialDeptIds.push($(this).data('value'));
    });
    if (initialDeptIds.length > 0) {
        filterChannelsByDepartments(initialDeptIds);
    }
});
</script>
@endpush
