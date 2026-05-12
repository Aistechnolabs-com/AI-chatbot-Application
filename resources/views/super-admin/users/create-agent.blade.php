@extends('layouts.master')

@section('title', 'Create Agent')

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
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Create Agent under {{ $admin->name }}</h4>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Agent Information</h4>
                </div>
                <div class="card-body">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Admin Info Banner -->
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 16px; padding: 20px 24px; margin-bottom: 24px; position: relative; overflow: hidden;">
                        <div style="position: absolute; top: -50%; right: -10%; width: 200px; height: 200px; background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); border-radius: 50%;"></div>
                        <div style="display: flex; align-items: center; gap: 16px; position: relative; z-index: 1;">
                            <div style="width: 50px; height: 50px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                                <i class="mdi mdi-account-tie" style="font-size: 1.5rem; color: #fff;"></i>
                            </div>
                            <div>
                                <p style="margin: 0; font-size: 0.85rem; color: rgba(255,255,255,0.8);">Creating agent under</p>
                                <h5 style="margin: 0; font-weight: 700; color: #fff;">{{ $admin->name }}</h5>
                                <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: rgba(255,255,255,0.7);">{{ $admin->email }}</p>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('super-admin.users.store-agent', $admin) }}" method="POST">
                        @csrf

                        <!-- Basic Information -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                           id="name" name="name" value="{{ old('name') }}" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('username') is-invalid @enderror"
                                           id="username" name="username" value="{{ old('username') }}" required>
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
                                    <input type="email" class="form-control @error('email') is-invalid @enderror"
                                           id="email" name="email" value="{{ old('email') }}" required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="text" class="form-control @error('phone') is-invalid @enderror"
                                           id="phone" name="phone" value="{{ old('phone') }}">
                                    @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                    <div class="password-wrapper">
                                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                                               id="password" name="password" required>
                                        <button type="button" class="password-toggle" id="togglePassword" title="Show/Hide Password">
                                            <i class="mdi mdi-eye-outline" id="togglePasswordIcon"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">Minimum 8 characters</small>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="password_confirmation" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                    <div class="password-wrapper">
                                        <input type="password" class="form-control"
                                               id="password_confirmation" name="password_confirmation" required>
                                        <button type="button" class="password-toggle" id="togglePasswordConfirmation" title="Show/Hide Password">
                                            <i class="mdi mdi-eye-outline" id="togglePasswordConfirmationIcon"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Access Configuration Section -->
                        <div style="background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 10px 40px rgba(16, 185, 129, 0.15), 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 28px;">
                            <!-- Header -->
                            <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 28px 32px; position: relative; overflow: hidden;">
                                <div style="position: absolute; top: -60%; right: -15%; width: 350px; height: 350px; background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%); border-radius: 50%;"></div>
                                <div style="position: absolute; bottom: -50%; left: 5%; width: 250px; height: 250px; background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%); border-radius: 50%;"></div>
                                <div style="display: flex; align-items: center; gap: 18px; position: relative; z-index: 1;">
                                    <div style="width: 56px; height: 56px; background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border-radius: 16px; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 24px rgba(0,0,0,0.15);">
                                        <i class="mdi mdi-shield-key" style="font-size: 1.6rem; color: #fff;"></i>
                                    </div>
                                    <div>
                                        <h5 style="margin: 0; font-weight: 700; font-size: 1.35rem; color: #fff; letter-spacing: -0.02em;">Access Configuration</h5>
                                        <p style="margin: 4px 0 0 0; color: rgba(255,255,255,0.85); font-size: 0.95rem;">Assign access from {{ $admin->name }}'s available pool</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Info Alert -->
                            <div style="margin: 20px 32px 0 32px; padding: 14px 18px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-radius: 12px; border-left: 4px solid #f59e0b;">
                                <div style="display: flex; align-items: flex-start; gap: 12px;">
                                    <i class="mdi mdi-information" style="color: #b45309; font-size: 1.2rem; margin-top: 1px;"></i>
                                    <div>
                                        <p style="margin: 0; font-weight: 600; color: #92400e; font-size: 0.9rem;">Limited to Admin's Access</p>
                                        <p style="margin: 4px 0 0 0; color: #a16207; font-size: 0.85rem;">Only showing companies, departments, and channels that {{ $admin->name }} has access to.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Body -->
                            <div style="padding: 32px; background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);">

                                <!-- Step Progress Indicator -->
                                <div style="background: #fff; border-radius: 20px; padding: 24px 32px; margin-bottom: 28px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; position: relative;">
                                        <div style="position: absolute; top: 24px; left: 80px; right: 80px; height: 4px; background: #e2e8f0; border-radius: 2px; z-index: 0;"></div>
                                        <div id="stepProgressLine" style="position: absolute; top: 24px; left: 80px; height: 4px; background: linear-gradient(90deg, #10b981 0%, #059669 100%); border-radius: 2px; z-index: 1; width: 0%; transition: width 0.5s ease;"></div>

                                        <div id="step1" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 52px; height: 52px; border-radius: 50%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; box-shadow: 0 8px 24px rgba(16, 185, 129, 0.4); border: 4px solid #fff; transition: all 0.4s ease;">
                                                <span>1</span>
                                            </div>
                                            <span style="margin-top: 10px; font-weight: 700; font-size: 0.9rem; color: #10b981;">Companies</span>
                                        </div>

                                        <div id="step2" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 52px; height: 52px; border-radius: 50%; background: #fff; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 4px solid #e2e8f0; transition: all 0.4s ease;">
                                                <span>2</span>
                                            </div>
                                            <span style="margin-top: 10px; font-weight: 600; font-size: 0.9rem; color: #94a3b8;">Departments</span>
                                        </div>

                                        <div id="step3" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 52px; height: 52px; border-radius: 50%; background: #fff; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 4px solid #e2e8f0; transition: all 0.4s ease;">
                                                <span>3</span>
                                            </div>
                                            <span style="margin-top: 10px; font-weight: 600; font-size: 0.9rem; color: #94a3b8;">Channels</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Companies Selection Card -->
                                <div id="companyCard" style="background: #fff; border-radius: 18px; padding: 26px; margin-bottom: 18px; border: 2px solid #10b981; box-shadow: 0 8px 24px rgba(16, 185, 129, 0.12); position: relative; overflow: hidden; transition: all 0.3s ease;">
                                    <div style="position: absolute; top: 0; left: 0; width: 5px; height: 100%; background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);"></div>

                                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                                        <div style="width: 50px; height: 50px; border-radius: 14px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 16px rgba(59, 130, 246, 0.35);">
                                            <i class="mdi mdi-office-building" style="font-size: 1.4rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1.1rem; color: #1e293b;">Select Companies <span style="color: #ef4444;">*</span></h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: #64748b;">Choose one or more companies</p>
                                        </div>
                                        <div id="companyBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 8px 16px; border-radius: 24px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                            <span style="width: 10px; height: 10px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>

                                    <select class="form-select" id="company_ids" name="company_ids[]" multiple required style="display: none;">
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" {{ in_array($company->id, old('company_ids', [])) ? 'selected' : '' }}>{{ $company->company_name }}</option>
                                        @endforeach
                                    </select>

                                    <div id="companyGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 12px;">
                                        @foreach($companies as $company)
                                        <label class="company-option" data-value="{{ $company->id }}" style="display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 12px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                            <div class="custom-checkbox" style="width: 24px; height: 24px; border-radius: 8px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                <i class="mdi mdi-check" style="color: #fff; font-size: 14px; opacity: 0; transition: opacity 0.2s ease;"></i>
                                            </div>
                                            <span style="font-weight: 600; color: #334155; font-size: 0.95rem;">{{ $company->company_name }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                    @error('company_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror

                                    <div style="display: flex; align-items: flex-start; gap: 10px; margin-top: 18px; padding: 14px 16px; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-radius: 12px;">
                                        <i class="mdi mdi-information-outline" style="color: #3b82f6; font-size: 1.1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.9rem; color: #1e40af; line-height: 1.5;">Departments will automatically filter based on your company selection.</span>
                                    </div>
                                </div>

                                <!-- Departments Selection Card -->
                                <div id="departmentCard" style="background: #f8fafc; border-radius: 18px; padding: 26px; margin-bottom: 18px; border: 2px solid #e2e8f0; position: relative; overflow: hidden; opacity: 0.6; pointer-events: none; transition: all 0.3s ease;">
                                    <div style="position: absolute; top: 0; left: 0; width: 5px; height: 100%; background: #cbd5e1;"></div>

                                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                                        <div style="width: 50px; height: 50px; border-radius: 14px; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 16px rgba(139, 92, 246, 0.35);">
                                            <i class="mdi mdi-domain" style="font-size: 1.4rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1.1rem; color: #1e293b;">Select Departments <span style="color: #ef4444;">*</span></h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: #64748b;">Choose from {{ $admin->name }}'s departments</p>
                                        </div>
                                        <div id="deptBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 8px 16px; border-radius: 24px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                            <span style="width: 10px; height: 10px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>

                                    <select class="form-select" id="department_ids" name="department_ids[]" multiple required style="display: none;">
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}" data-company="{{ $dept->company_id }}" {{ in_array($dept->id, old('department_ids', [])) ? 'selected' : '' }}>{{ $dept->department_name }} ({{ $dept->company->company_name ?? 'N/A' }})</option>
                                        @endforeach
                                    </select>

                                    <div id="deptEmptyState" style="text-align: center; padding: 40px 20px;">
                                        <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-arrow-up-circle-outline" style="font-size: 2rem; color: #94a3b8;"></i>
                                        </div>
                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0;">Waiting for Selection</p>
                                        <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Please select companies first</p>
                                    </div>

                                    <div id="deptGrid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px;">
                                        @foreach($departments as $dept)
                                        <label class="dept-option" data-value="{{ $dept->id }}" data-company="{{ $dept->company_id }}" style="display: none; align-items: center; gap: 12px; padding: 14px 18px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 12px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                            <div class="custom-checkbox" style="width: 24px; height: 24px; border-radius: 8px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                <i class="mdi mdi-check" style="color: #fff; font-size: 14px; opacity: 0; transition: opacity 0.2s ease;"></i>
                                            </div>
                                            <div style="flex: 1; min-width: 0;">
                                                <span style="font-weight: 600; color: #334155; font-size: 0.95rem; display: block;">{{ $dept->department_name }}</span>
                                                <span style="font-size: 0.8rem; color: #94a3b8;">{{ $dept->company->company_name ?? 'N/A' }}</span>
                                            </div>
                                        </label>
                                        @endforeach
                                    </div>
                                    @error('department_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror

                                    <div style="display: flex; align-items: flex-start; gap: 10px; margin-top: 18px; padding: 14px 16px; background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%); border-radius: 12px;">
                                        <i class="mdi mdi-information-outline" style="color: #8b5cf6; font-size: 1.1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.9rem; color: #6b21a8; line-height: 1.5;">Select departments to enable channel selection.</span>
                                    </div>
                                </div>

                                <!-- Channels Selection Card -->
                                <div id="channelCard" style="background: #f8fafc; border-radius: 18px; padding: 26px; border: 2px solid #e2e8f0; position: relative; overflow: hidden; opacity: 0.6; pointer-events: none; transition: all 0.3s ease;">
                                    <div style="position: absolute; top: 0; left: 0; width: 5px; height: 100%; background: #cbd5e1;"></div>

                                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                                        <div style="width: 50px; height: 50px; border-radius: 14px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 16px rgba(16, 185, 129, 0.35);">
                                            <i class="mdi mdi-forum" style="font-size: 1.4rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1.1rem; color: #1e293b;">Select Channels</h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: #64748b;">Choose from {{ $admin->name }}'s channels</p>
                                        </div>
                                        <div id="channelBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 8px 16px; border-radius: 24px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                            <span style="width: 10px; height: 10px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>

                                    <select class="form-select" id="channel_ids" name="channel_ids[]" multiple style="display: none;">
                                        @foreach($availableChannels as $channel)
                                            <option value="{{ $channel->id }}" {{ in_array($channel->id, old('channel_ids', [])) ? 'selected' : '' }}>{{ $channel->name }} [{{ ucfirst($channel->type) }}]</option>
                                        @endforeach
                                    </select>

                                    <div id="channelEmptyState" style="text-align: center; padding: 40px 20px;">
                                        <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-forum-outline" style="font-size: 2rem; color: #94a3b8;"></i>
                                        </div>
                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0;">Waiting for Selection</p>
                                        <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Select departments first</p>
                                    </div>

                                    <div id="channelGrid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px;">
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
                                        @endphp
                                        <label class="channel-option" data-value="{{ $channel->id }}" style="display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 12px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                            <div class="custom-checkbox" style="width: 24px; height: 24px; border-radius: 8px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                <i class="mdi mdi-check" style="color: #fff; font-size: 14px; opacity: 0; transition: opacity 0.2s ease;"></i>
                                            </div>
                                            <div style="width: 32px; height: 32px; border-radius: 8px; background: {{ $typeColor }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                <i class="mdi {{ $typeIcon }}" style="color: #fff; font-size: 1rem;"></i>
                                            </div>
                                            <div style="flex: 1; min-width: 0;">
                                                <span style="font-weight: 600; color: #334155; font-size: 0.95rem; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $channel->name }}</span>
                                                <span style="font-size: 0.8rem; color: #94a3b8;">{{ ucfirst($channel->type) }}{{ $channel->short_code ? ' • ' . $channel->short_code : '' }}</span>
                                            </div>
                                        </label>
                                        @endforeach
                                    </div>
                                    @error('channel_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror

                                    <div style="display: flex; align-items: flex-start; gap: 10px; margin-top: 18px; padding: 14px 16px; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-radius: 12px;">
                                        <i class="mdi mdi-information-outline" style="color: #059669; font-size: 1.1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.9rem; color: #065f46; line-height: 1.5;">Leave empty to grant no channel access. Select specific channels to assign.</span>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <div style="background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border: 1px solid #a7f3d0; border-radius: 16px; padding: 20px 24px; margin-bottom: 24px; position: relative; overflow: hidden;">
                            <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(180deg, #10b981 0%, #059669 100%);"></div>
                            <div style="display: flex; align-items: center; gap: 10px; font-weight: 700; color: #065f46; margin-bottom: 12px;">
                                <i class="mdi mdi-check-circle" style="font-size: 1.2rem;"></i>
                                Agent Permissions
                            </div>
                            <ul style="margin: 0; padding-left: 0; list-style: none; color: #065f46;">
                                <li style="margin-bottom: 8px; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Report to {{ $admin->name }}
                                </li>
                                <li style="margin-bottom: 8px; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Access only selected companies, departments, and channels
                                </li>
                                <li style="margin-bottom: 8px; padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    View and manage conversations in assigned channels
                                </li>
                                <li style="padding-left: 24px; position: relative;">
                                    <span style="position: absolute; left: 0; color: #10b981; font-weight: 700;">✓</span>
                                    Create and edit contacts and companies
                                </li>
                            </ul>
                        </div>

                        <div class="d-flex justify-content-end gap-2 flex-wrap">
                            <a href="{{ route('super-admin.users.index') }}" class="btn btn-secondary me-2">
                                <i class="mdi mdi-arrow-left me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-success">
                                <i class="mdi mdi-account-plus me-1"></i> Create Agent
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Admin Current Agents -->
            @if($admin->agents->count() > 0)
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="header-title mb-0">{{ $admin->name }}'s Current Agents ({{ $admin->agents->count() }})</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($admin->agents as $existingAgent)
                                <div class="col-md-6 mb-2">
                                    <div class="d-flex align-items-center p-2 rounded" style="background: #f8fafc;">
                                        <div class="flex-shrink-0">
                                            <div class="avatar-sm rounded-circle bg-success d-flex align-items-center justify-content-center">
                                                <span class="text-white fw-bold">{{ substr($existingAgent->name, 0, 1) }}</span>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 ms-2">
                                            <h6 class="mb-0">{{ $existingAgent->name }}</h6>
                                            <small class="text-muted">{{ $existingAgent->email }}</small>
                                        </div>
                                        <span class="badge {{ $existingAgent->status == 'active' ? 'bg-success' : 'bg-warning' }}">
                                            {{ ucfirst($existingAgent->status) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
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

    // Update step indicators
    function updateSteps() {
        const companyCount = $('#company_ids').val() ? $('#company_ids').val().length : 0;
        const deptCount = $('#department_ids').val() ? $('#department_ids').val().length : 0;
        const channelCount = $('#channel_ids').val() ? $('#channel_ids').val().length : 0;

        let progress = 0;

        // Reset all steps
        $('#step1, #step2, #step3').each(function() {
            $(this).find('.step-num').css({
                'background': '#fff',
                'color': '#94a3b8',
                'border-color': '#e2e8f0',
                'box-shadow': '0 4px 12px rgba(0,0,0,0.08)'
            }).html('<span>' + $(this).find('.step-num span').text() + '</span>');
            $(this).find('span:last').css({ 'color': '#94a3b8', 'font-weight': '600' });
        });

        // Step 1 active by default
        $('#step1 .step-num').css({
            'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
            'color': '#fff',
            'border-color': 'transparent',
            'box-shadow': '0 8px 24px rgba(16, 185, 129, 0.4)'
        }).html('<span>1</span>');
        $('#step1 span:last').css({ 'color': '#10b981', 'font-weight': '700' });

        if (companyCount > 0) {
            $('#step1 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.4rem;"></i>');
            $('#step2 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 8px 24px rgba(16, 185, 129, 0.4)'
            });
            $('#step2 span:last').css({ 'color': '#10b981', 'font-weight': '700' });
            progress = 33;
        }

        if (deptCount > 0) {
            $('#step2 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.4rem;"></i>');
            $('#step3 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 8px 24px rgba(16, 185, 129, 0.4)'
            });
            $('#step3 span:last').css({ 'color': '#10b981', 'font-weight': '700' });
            progress = 66;
        }

        if (channelCount > 0) {
            $('#step3 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.4rem;"></i>');
            progress = 100;
        }

        $('#stepProgressLine').css('width', progress + '%');
    }

    // Company selection
    $('#companyGrid').on('click', '.company-option', function() {
        $(this).toggleClass('selected');

        const selectedValues = [];
        $('#companyGrid .company-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });

        $('#company_ids').val(selectedValues);
        updateBadge('#companyBadge', selectedValues.length);
        updateSteps();

        filterDepartments(selectedValues);
    });

    // Filter departments based on selected companies (local filtering - no AJAX)
    function filterDepartments(companyIds) {
        // Clear current department and channel selections
        $('#department_ids').val([]);
        $('#channel_ids').val([]);
        updateBadge('#deptBadge', 0);
        updateBadge('#channelBadge', 0);

        // Reset department options
        $('#deptGrid .dept-option').removeClass('selected').hide();

        // Disable channel card
        $('#channelCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
        $('#channelCard > div:first').css('background', '#cbd5e1');
        $('#channelGrid').hide();
        $('#channelEmptyState').show();

        if (companyIds && companyIds.length > 0) {
            // Show departments that belong to selected companies
            let visibleCount = 0;
            $('#deptGrid .dept-option').each(function() {
                const deptCompanyId = parseInt($(this).data('company'));
                if (companyIds.includes(deptCompanyId)) {
                    $(this).show();
                    visibleCount++;
                }
            });

            if (visibleCount > 0) {
                $('#deptGrid').css('display', 'grid');
                $('#deptEmptyState').hide();
                $('#departmentCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'background': '#fff', 'border-color': '#8b5cf6' });
                $('#departmentCard > div:first').css('background', 'linear-gradient(180deg, #8b5cf6 0%, #6d28d9 100%)');
            } else {
                $('#deptGrid').hide();
                $('#deptEmptyState').show().html(`
                    <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="mdi mdi-alert-circle-outline" style="font-size: 2rem; color: #ef4444;"></i>
                    </div>
                    <p style="font-weight: 600; color: #ef4444; margin: 0 0 4px 0;">No Departments</p>
                    <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Admin has no departments in selected companies</p>
                `);
                $('#departmentCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
                $('#departmentCard > div:first').css('background', '#cbd5e1');
            }
        } else {
            // No companies selected - disable department card
            $('#deptGrid').hide();
            $('#deptEmptyState').show().html(`
                <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="mdi mdi-arrow-up-circle-outline" style="font-size: 2rem; color: #94a3b8;"></i>
                </div>
                <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0;">Waiting for Selection</p>
                <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Please select companies first</p>
            `);
            $('#departmentCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
            $('#departmentCard > div:first').css('background', '#cbd5e1');
        }
    }

    // Department selection
    $(document).on('click', '.dept-option', function() {
        if (!$(this).is(':visible')) return;

        $(this).toggleClass('selected');

        const selectedValues = [];
        $('#deptGrid .dept-option.selected:visible').each(function() {
            selectedValues.push($(this).data('value'));
        });

        // Update hidden select
        $('#department_ids option').prop('selected', false);
        selectedValues.forEach(function(val) {
            $('#department_ids option[value="' + val + '"]').prop('selected', true);
        });

        updateBadge('#deptBadge', selectedValues.length);
        updateSteps();

        enableChannelSelection(selectedValues.length > 0);
    });

    // Enable/disable channel selection based on department selection
    function enableChannelSelection(hasSelectedDepts) {
        // Clear channel selections when departments change
        $('#channel_ids').val([]);
        $('#channelGrid .channel-option').removeClass('selected');
        updateBadge('#channelBadge', 0);

        if (hasSelectedDepts) {
            // Enable channel card and show all channels (admin's channels are pre-filtered)
            $('#channelGrid').css('display', 'grid');
            $('#channelEmptyState').hide();
            $('#channelCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'background': '#fff', 'border-color': '#10b981' });
            $('#channelCard > div:first').css('background', 'linear-gradient(180deg, #10b981 0%, #059669 100%)');

            // Check if we have any channels
            if ($('#channelGrid .channel-option').length === 0) {
                $('#channelGrid').hide();
                $('#channelEmptyState').show().html(`
                    <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="mdi mdi-alert-circle-outline" style="font-size: 2rem; color: #ef4444;"></i>
                    </div>
                    <p style="font-weight: 600; color: #ef4444; margin: 0 0 4px 0;">No Channels Available</p>
                    <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Admin has no channels to assign</p>
                `);
            }
        } else {
            // Disable channel card
            $('#channelGrid').hide();
            $('#channelEmptyState').show().html(`
                <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="mdi mdi-forum-outline" style="font-size: 2rem; color: #94a3b8;"></i>
                </div>
                <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0;">Waiting for Selection</p>
                <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Select departments first</p>
            `);
            $('#channelCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
            $('#channelCard > div:first').css('background', '#cbd5e1');
        }
    }

    // Channel selection
    $(document).on('click', '.channel-option', function() {
        $(this).toggleClass('selected');

        const selectedValues = [];
        $('#channelGrid .channel-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });

        // Update hidden select
        $('#channel_ids option').prop('selected', false);
        selectedValues.forEach(function(val) {
            $('#channel_ids option[value="' + val + '"]').prop('selected', true);
        });

        updateBadge('#channelBadge', selectedValues.length);
        updateSteps();
    });

    // CSS styles for selection states
    $('<style>')
        .text(`
            .company-option.selected,
            .dept-option.selected,
            .channel-option.selected {
                background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%) !important;
                border-color: #10b981 !important;
                box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25) !important;
            }
            .company-option.selected .custom-checkbox,
            .dept-option.selected .custom-checkbox,
            .channel-option.selected .custom-checkbox {
                background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
                border-color: transparent !important;
            }
            .company-option.selected .custom-checkbox i,
            .dept-option.selected .custom-checkbox i,
            .channel-option.selected .custom-checkbox i {
                opacity: 1 !important;
            }
            .company-option:hover:not(.selected),
            .dept-option:hover:not(.selected),
            .channel-option:hover:not(.selected) {
                background: #f1f5f9 !important;
                border-color: #94a3b8 !important;
                transform: translateY(-2px);
            }
        `)
        .appendTo('head');

    updateSteps();
});
</script>
@endpush
