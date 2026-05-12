@extends('layouts.master')

@section('title', 'Create User')

@push('css')
<style>
    @keyframes spin { to { transform: rotate(360deg); } }
    
    /* Hide check icon by default */
    #companyGrid .company-option .check-icon,
    #deptGrid .dept-option .check-icon,
    #channelGrid .channel-option .check-icon {
        opacity: 0;
    }
    
    .company-option:hover, .dept-option:hover, .channel-option:hover { 
        border-color: #667eea !important; 
        background: #fff !important;
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.15);
    }
    
    /* Selected state styles - high specificity */
    #companyGrid .company-option.selected,
    #deptGrid .dept-option.selected,
    #channelGrid .channel-option.selected {
        border-color: #667eea !important;
        background: linear-gradient(135deg, #eff6ff 0%, #e0e7ff 100%) !important;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.25) !important;
    }
    
    /* Custom checkbox background when selected */
    #companyGrid .company-option.selected > .custom-checkbox,
    #deptGrid .dept-option.selected > .custom-checkbox,
    #channelGrid .channel-option.selected > .custom-checkbox {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        border-color: transparent !important;
        border: none !important;
    }
    
    /* Show check icon when selected */
    #companyGrid .company-option.selected .check-icon,
    #deptGrid .dept-option.selected .check-icon,
    #channelGrid .channel-option.selected .check-icon {
        opacity: 1 !important;
        color: #fff !important;
    }
</style>
@endpush

@section('content')
<!-- Header Section -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="card-title mb-1">Create New User</h4>
        <p class="text-muted mb-0">Add a new user to the system</p>
    </div>
    <a href="{{ route('crm.users.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="mdi mdi-arrow-left me-2"></i> Back to Users
    </a>
</div>

<!-- Create User Form -->
<div class="row">
    <div class="col-md-8">
        <div class="card border-0">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="mdi mdi-account-plus me-2 text-primary"></i>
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

                <form method="POST" action="{{ route('crm.users.store') }}" id="createUserForm">
                    @csrf

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
                                    placeholder="Enter full name" value="{{ old('name') }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                                <input type="text" id="username" name="username" class="form-control @error('username') is-invalid @enderror"
                                    placeholder="Enter username" value="{{ old('username') }}" required>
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
                                    placeholder="Enter email address" value="{{ old('email') }}" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="text" id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror"
                                    placeholder="e.g., +1 (555) 123-4567" value="{{ old('phone') }}"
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
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <div class="password-wrapper">
                                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                                        placeholder="Enter password" required>
                                    <button type="button" class="password-toggle" id="togglePassword" title="Show/Hide Password">
                                        <i class="mdi mdi-eye-outline" id="togglePasswordIcon"></i>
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
                                        placeholder="Confirm password" required>
                                    <button type="button" class="password-toggle" id="togglePasswordConfirmation" title="Show/Hide Password">
                                        <i class="mdi mdi-eye-outline" id="togglePasswordConfirmationIcon"></i>
                                    </button>
                                </div>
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
                                        <option value="{{ $role->name }}" {{ old('role') == $role->name ? 'selected' : '' }}>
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
                                    <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <!-- Access Configuration Section (for Agents) -->
                    <div id="accessConfigSection" style="display: none;">
                        <div style="background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 10px 40px rgba(16, 185, 129, 0.15), 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 28px; margin-top: 24px;">
                            <!-- Header -->
                            <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 24px 28px; position: relative; overflow: hidden;">
                                <div style="position: absolute; top: -60%; right: -15%; width: 350px; height: 350px; background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%); border-radius: 50%;"></div>
                                <div style="display: flex; align-items: center; gap: 16px; position: relative; z-index: 1;">
                                    <div style="width: 50px; height: 50px; background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border-radius: 14px; display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 20px rgba(0,0,0,0.15);">
                                        <i class="mdi mdi-shield-key" style="font-size: 1.4rem; color: #fff;"></i>
                                    </div>
                                    <div>
                                        <h5 style="margin: 0; font-weight: 700; font-size: 1.2rem; color: #fff; letter-spacing: -0.02em;">Access Configuration</h5>
                                        <p style="margin: 4px 0 0 0; color: rgba(255,255,255,0.85); font-size: 0.9rem;">Assign access from your available pool</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Info Alert -->
                            <div style="margin: 16px 24px 0 24px; padding: 12px 16px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-radius: 10px; border-left: 4px solid #f59e0b;">
                                <div style="display: flex; align-items: flex-start; gap: 10px;">
                                    <i class="mdi mdi-information" style="color: #b45309; font-size: 1.1rem; margin-top: 1px;"></i>
                                    <div>
                                        <p style="margin: 0; font-weight: 600; color: #92400e; font-size: 0.85rem;">Limited to Your Access</p>
                                        <p style="margin: 3px 0 0 0; color: #a16207; font-size: 0.8rem;">Only showing companies, departments, and channels you have access to.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Body -->
                            <div style="padding: 28px; background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);">
                                
                                <!-- Step Progress Indicator -->
                                <div style="background: #fff; border-radius: 16px; padding: 20px 28px; margin-bottom: 24px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; position: relative;">
                                        <div style="position: absolute; top: 20px; left: 70px; right: 70px; height: 4px; background: #e2e8f0; border-radius: 2px; z-index: 0;"></div>
                                        <div id="stepProgressLine" style="position: absolute; top: 20px; left: 70px; height: 4px; background: linear-gradient(90deg, #10b981 0%, #059669 100%); border-radius: 2px; z-index: 1; width: 0%; transition: width 0.5s ease;"></div>
                                        
                                        <div id="step1" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1rem; box-shadow: 0 6px 20px rgba(16, 185, 129, 0.4); border: 3px solid #fff; transition: all 0.4s ease;">
                                                <span>1</span>
                                            </div>
                                            <span style="margin-top: 8px; font-weight: 700; font-size: 0.85rem; color: #10b981;">Companies</span>
                                        </div>
                                        
                                        <div id="step2" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 44px; height: 44px; border-radius: 50%; background: #fff; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 3px solid #e2e8f0; transition: all 0.4s ease;">
                                                <span>2</span>
                                            </div>
                                            <span style="margin-top: 8px; font-weight: 600; font-size: 0.85rem; color: #94a3b8;">Departments</span>
                                        </div>
                                        
                                        <div id="step3" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 44px; height: 44px; border-radius: 50%; background: #fff; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 3px solid #e2e8f0; transition: all 0.4s ease;">
                                                <span>3</span>
                                            </div>
                                            <span style="margin-top: 8px; font-weight: 600; font-size: 0.85rem; color: #94a3b8;">Channels</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Companies Selection Card -->
                                <div id="companyCard" style="background: #fff; border-radius: 16px; padding: 22px; margin-bottom: 16px; border: 2px solid #10b981; box-shadow: 0 6px 20px rgba(16, 185, 129, 0.12); position: relative; overflow: hidden; transition: all 0.3s ease;">
                                    <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);"></div>
                                    
                                    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px;">
                                        <div style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.35);">
                                            <i class="mdi mdi-office-building" style="font-size: 1.2rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1rem; color: #1e293b;">Select Companies <span style="color: #ef4444;">*</span></h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.8rem; color: #64748b;">Choose one or more companies</p>
                                        </div>
                                        <div id="companyBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>
                                    
                                    <select class="form-select" id="company_ids" name="company_ids[]" multiple style="display: none;">
                                        @foreach($companies as $company)
                                            <option value="{{ $company->id }}" {{ in_array($company->id, old('company_ids', [])) ? 'selected' : '' }}>{{ $company->company_name }}</option>
                                        @endforeach
                                    </select>
                                    
                                    <div id="companyGrid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 10px;">
                                        @foreach($companies as $company)
                                        <div class="company-option {{ in_array($company->id, old('company_ids', [])) ? 'selected' : '' }}" data-value="{{ $company->id }}" role="button" tabindex="0" aria-pressed="{{ in_array($company->id, old('company_ids', [])) ? 'true' : 'false' }}" aria-label="{{ $company->company_name }}" style="display: flex; align-items: center; gap: 10px; padding: 12px 14px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 10px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                            <div class="custom-checkbox" style="width: 22px; height: 22px; border-radius: 6px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                <i class="mdi mdi-check check-icon" style="color: #fff; font-size: 13px; transition: opacity 0.2s ease;"></i>
                                            </div>
                                            <span style="font-weight: 600; color: #334155; font-size: 0.9rem;">{{ $company->company_name }}</span>
                                        </div>
                                        @endforeach
                                    </div>
                                    @error('company_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror
                                    
                                    <div style="display: flex; align-items: flex-start; gap: 8px; margin-top: 14px; padding: 12px 14px; background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-radius: 10px;">
                                        <i class="mdi mdi-information-outline" style="color: #3b82f6; font-size: 1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.85rem; color: #1e40af; line-height: 1.5;">Departments will automatically filter based on your company selection.</span>
                                    </div>
                                </div>

                                <!-- Departments Selection Card -->
                                <div id="departmentCard" style="background: #f8fafc; border-radius: 16px; padding: 22px; margin-bottom: 16px; border: 2px solid #e2e8f0; position: relative; overflow: hidden; opacity: 0.6; pointer-events: none; transition: all 0.3s ease;">
                                    <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #cbd5e1;"></div>
                                    
                                    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px;">
                                        <div style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(139, 92, 246, 0.35);">
                                            <i class="mdi mdi-domain" style="font-size: 1.2rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1rem; color: #1e293b;">Select Departments <span style="color: #ef4444;">*</span></h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.8rem; color: #64748b;">Choose from your departments</p>
                                        </div>
                                        <div id="deptBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>
                                    
                                    <select class="form-select" id="department_ids" name="department_ids[]" multiple required style="display: none;">
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}" data-company="{{ $dept->company_id }}" {{ in_array($dept->id, old('department_ids', [])) ? 'selected' : '' }}>{{ $dept->department_name }} ({{ $dept->company->company_name ?? 'N/A' }})</option>
                                        @endforeach
                                    </select>
                                    
                                    <div id="deptEmptyState" style="text-align: center; padding: 30px 15px;">
                                        <div style="width: 60px; height: 60px; margin: 0 auto 12px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-arrow-up-circle-outline" style="font-size: 1.6rem; color: #94a3b8;"></i>
                                        </div>
                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0; font-size: 0.9rem;">Waiting for Selection</p>
                                        <p style="color: #94a3b8; font-size: 0.85rem; margin: 0;">Please select companies first</p>
                                    </div>
                                    
                                    <div id="deptGrid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px;">
                                        @foreach($departments as $dept)
                                        <div class="dept-option {{ in_array($dept->id, old('department_ids', [])) ? 'selected' : '' }}" data-value="{{ $dept->id }}" data-company="{{ $dept->company_id }}" role="button" tabindex="0" aria-pressed="{{ in_array($dept->id, old('department_ids', [])) ? 'true' : 'false' }}" aria-label="{{ $dept->department_name }} - {{ $dept->company->company_name ?? 'N/A' }}" style="display: none; align-items: center; gap: 10px; padding: 12px 14px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 10px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                            <div class="custom-checkbox" style="width: 22px; height: 22px; border-radius: 6px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                <i class="mdi mdi-check check-icon" style="color: #fff; font-size: 13px; transition: opacity 0.2s ease;"></i>
                                            </div>
                                            <div style="flex: 1; min-width: 0;">
                                                <span style="font-weight: 600; color: #334155; font-size: 0.9rem; display: block;">{{ $dept->department_name }}</span>
                                                <span style="font-size: 0.75rem; color: #94a3b8;">{{ $dept->company->company_name ?? 'N/A' }}</span>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                    @error('department_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror
                                    
                                    <div style="display: flex; align-items: flex-start; gap: 8px; margin-top: 14px; padding: 12px 14px; background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%); border-radius: 10px;">
                                        <i class="mdi mdi-information-outline" style="color: #8b5cf6; font-size: 1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.85rem; color: #6b21a8; line-height: 1.5;">Select departments to enable channel selection.</span>
                                    </div>
                                </div>

                                <!-- Channels Selection Card -->
                                <div id="channelCard" style="background: #f8fafc; border-radius: 16px; padding: 22px; border: 2px solid #e2e8f0; position: relative; overflow: hidden; opacity: 0.6; pointer-events: none; transition: all 0.3s ease;">
                                    <div style="position: absolute; top: 0; left: 0; width: 4px; height: 100%; background: #cbd5e1;"></div>
                                    
                                    <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 18px;">
                                        <div style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);">
                                            <i class="mdi mdi-forum" style="font-size: 1.2rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1rem; color: #1e293b;">Select Channels</h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.8rem; color: #64748b;">Choose from your channels</p>
                                        </div>
                                        <div id="channelBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 6px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; display: flex; align-items: center; gap: 6px;">
                                            <span style="width: 8px; height: 8px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>
                                    
                                    <select class="form-select" id="channel_ids" name="channel_ids[]" multiple style="display: none;">
                                        @foreach($availableChannels as $channel)
                                            <option value="{{ $channel->id }}" {{ in_array($channel->id, old('channel_ids', [])) ? 'selected' : '' }}>{{ $channel->name }} [{{ ucfirst($channel->type) }}]</option>
                                        @endforeach
                                    </select>
                                    
                                    <div id="channelEmptyState" style="text-align: center; padding: 30px 15px;">
                                        <div style="width: 60px; height: 60px; margin: 0 auto 12px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-forum-outline" style="font-size: 1.6rem; color: #94a3b8;"></i>
                                        </div>
                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0; font-size: 0.9rem;">Waiting for Selection</p>
                                        <p style="color: #94a3b8; font-size: 0.85rem; margin: 0;">Select departments first</p>
                                    </div>
                                    
                                    <div id="channelGrid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px;">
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
                                            // Get department IDs for this channel
                                            $channelDeptIds = $channel->departments->pluck('id')->toArray();
                                        @endphp
                                        <div class="channel-option {{ in_array($channel->id, old('channel_ids', [])) ? 'selected' : '' }}" data-value="{{ $channel->id }}" data-departments="{{ implode(',', $channelDeptIds) }}" role="button" tabindex="0" aria-pressed="{{ in_array($channel->id, old('channel_ids', [])) ? 'true' : 'false' }}" aria-label="{{ $channel->name }} - {{ ucfirst($channel->type) }}" style="display: none; align-items: center; gap: 10px; padding: 12px 14px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 10px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                            <div class="custom-checkbox" style="width: 22px; height: 22px; border-radius: 6px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                                <i class="mdi mdi-check check-icon" style="color: #fff; font-size: 13px; transition: opacity 0.2s ease;"></i>
                                            </div>
                                            <div style="width: 28px; height: 28px; border-radius: 6px; background: {{ $typeColor }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                <i class="mdi {{ $typeIcon }}" style="color: #fff; font-size: 0.9rem;"></i>
                                            </div>
                                            <div style="flex: 1; min-width: 0;">
                                                <span style="font-weight: 600; color: #334155; font-size: 0.9rem; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $channel->name }}</span>
                                                <span style="font-size: 0.75rem; color: #94a3b8;">{{ ucfirst($channel->type) }}{{ $channel->short_code ? ' • ' . $channel->short_code : '' }}</span>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                    @error('channel_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror
                                    
                                    <div style="display: flex; align-items: flex-start; gap: 8px; margin-top: 14px; padding: 12px 14px; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-radius: 10px;">
                                        <i class="mdi mdi-information-outline" style="color: #059669; font-size: 1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.85rem; color: #065f46; line-height: 1.5;">Leave empty to grant no channel access. Select specific channels to assign.</span>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('crm.users.index') }}" class="btn btn-outline-secondary">
                            <i class="mdi mdi-close me-2"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="mdi mdi-content-save me-2"></i> Create User
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card border-0 bg-light">
            <div class="card-body">
                <h6 class="card-title mb-3">
                    <i class="mdi mdi-information me-2 text-info"></i>
                    Information
                </h6>
                <div class="mb-3">
                    <h6 class="mb-2">Available Roles:</h6>
                    @foreach($roles as $role)
                        @php
                            $badgeColor = match($role->name) {
                                'admin' => 'bg-danger',
                                'agent' => 'bg-success',
                                default => 'bg-primary'
                            };
                            $roleDescription = match($role->name) {
                                'admin' => 'Full system access and user management',
                                'agent' => 'CRM access and client management',
                                default => 'Custom role with assigned permissions'
                            };
                        @endphp
                        <div class="mb-2">
                            <span class="badge {{ $badgeColor }} me-2">{{ ucwords(str_replace('_', ' ', $role->name)) }}</span>
                            <small class="text-muted">{{ $roleDescription }}</small>
                        </div>
                    @endforeach
                </div>
                <div class="mb-3">
                    <h6 class="mb-2">Status Options:</h6>
                    <div class="mb-2">
                        <span class="badge bg-success me-2">Active</span>
                        <small class="text-muted">User can log in and access the system</small>
                    </div>
                    <div class="mb-2">
                        <span class="badge bg-warning me-2">Inactive</span>
                        <small class="text-muted">User cannot log in temporarily</small>
                    </div>
                </div>
                <div class="alert alert-info mb-0">
                    <small>
                        <i class="mdi mdi-lightbulb me-1"></i>
                        <strong>Note:</strong> Agents will have their own company, department, and channel assignments. Select them in the Access Configuration section.
                    </small>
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
                'box-shadow': '0 4px 12px rgba(0,0,0,0.08)'
            }).html('<span>' + (index + 1) + '</span>');
            $(this).find('span:last').css({ 'color': '#94a3b8', 'font-weight': '600' });
        });

        // Step 1 active by default
        $('#step1 .step-num').css({
            'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
            'color': '#fff',
            'border-color': 'transparent',
            'box-shadow': '0 6px 20px rgba(16, 185, 129, 0.4)'
        }).html('<span>1</span>');
        $('#step1 span:last').css({ 'color': '#10b981', 'font-weight': '700' });

        if (companyCount > 0) {
            $('#step1 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.2rem;"></i>');
            $('#step2 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 6px 20px rgba(16, 185, 129, 0.4)'
            }).html('<span>2</span>');
            $('#step2 span:last').css({ 'color': '#10b981', 'font-weight': '700' });
            progress = 33;
        }

        if (deptCount > 0) {
            $('#step2 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.2rem;"></i>');
            $('#step3 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 6px 20px rgba(16, 185, 129, 0.4)'
            }).html('<span>3</span>');
            $('#step3 span:last').css({ 'color': '#10b981', 'font-weight': '700' });
            progress = 66;
        }

        if (channelCount > 0) {
            $('#step3 .step-num').html('<i class="mdi mdi-check" style="font-size: 1.2rem;"></i>');
            progress = 100;
        }
        
        $('#stepProgressLine').css('width', progress + '%');
    }

    // Show/hide access config section based on role
    // Access config is needed for all roles (admin, agents, custom roles, etc.)
    $('#role').on('change', function() {
        const role = $(this).val();
        // Show access config for any role that is selected
        if (role) {
            $('#accessConfigSection').slideDown();
        } else {
            $('#accessConfigSection').slideUp();
        }
    });

    // Trigger on page load if role is already set
    const initialRole = $('#role').val();
    if (initialRole) {
        $('#accessConfigSection').show();
    }

    // Company selection - simple click handler
    $('#companyGrid').on('click', '.company-option', function() {
        $(this).toggleClass('selected');
        // Update aria-pressed for accessibility
        $(this).attr('aria-pressed', $(this).hasClass('selected'));
        
        // Update visual styles directly
        if ($(this).hasClass('selected')) {
            $(this).find('.custom-checkbox').css({
                'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'border-color': 'transparent'
            });
            $(this).find('.check-icon').css('opacity', '1');
        } else {
            $(this).find('.custom-checkbox').css({
                'background': 'transparent',
                'border-color': '#cbd5e1'
            });
            $(this).find('.check-icon').css('opacity', '0');
        }
        
        // Collect all selected company IDs
        const selectedValues = [];
        $('#companyGrid .company-option.selected').each(function() {
            selectedValues.push(parseInt($(this).data('value')));
        });
        
        // Update hidden select
        $('#company_ids option').prop('selected', false);
        selectedValues.forEach(function(val) {
            $('#company_ids option[value="' + val + '"]').prop('selected', true);
        });
        
        updateBadge('#companyBadge', selectedValues.length);
        updateSteps();
        filterDepartments(selectedValues);
    });

    // Filter departments based on selected companies (local filtering - no AJAX)
    function filterDepartments(companyIds) {
        // Clear current department and channel selections
        $('#department_ids option').prop('selected', false);
        $('#channel_ids option').prop('selected', false);
        updateBadge('#deptBadge', 0);
        updateBadge('#channelBadge', 0);
        
        // Reset department options
        $('#deptGrid .dept-option').removeClass('selected').hide();
        
        // Reset channel options
        $('#channelGrid .channel-option').removeClass('selected').hide();
        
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
                    $(this).css('display', 'flex').show();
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
                    <div style="width: 60px; height: 60px; margin: 0 auto 12px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="mdi mdi-alert-circle-outline" style="font-size: 1.6rem; color: #ef4444;"></i>
                    </div>
                    <p style="font-weight: 600; color: #ef4444; margin: 0 0 4px 0; font-size: 0.9rem;">No Departments</p>
                    <p style="color: #94a3b8; font-size: 0.85rem; margin: 0;">You have no departments in selected companies</p>
                `);
                $('#departmentCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
                $('#departmentCard > div:first').css('background', '#cbd5e1');
            }
        } else {
            // No companies selected - disable department card
            $('#deptGrid').hide();
            $('#deptEmptyState').show().html(`
                <div style="width: 60px; height: 60px; margin: 0 auto 12px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="mdi mdi-arrow-up-circle-outline" style="font-size: 1.6rem; color: #94a3b8;"></i>
                </div>
                <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0; font-size: 0.9rem;">Waiting for Selection</p>
                <p style="color: #94a3b8; font-size: 0.85rem; margin: 0;">Please select companies first</p>
            `);
            $('#departmentCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
            $('#departmentCard > div:first').css('background', '#cbd5e1');
        }
    }

    // Department selection - simple click handler
    $(document).on('click', '.dept-option', function() {
        if (!$(this).is(':visible')) return;
        
        $(this).toggleClass('selected');
        // Update aria-pressed for accessibility
        $(this).attr('aria-pressed', $(this).hasClass('selected'));
        
        // Update visual styles directly
        if ($(this).hasClass('selected')) {
            $(this).find('.custom-checkbox').css({
                'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'border-color': 'transparent'
            });
            $(this).find('.check-icon').css('opacity', '1');
        } else {
            $(this).find('.custom-checkbox').css({
                'background': 'transparent',
                'border-color': '#cbd5e1'
            });
            $(this).find('.check-icon').css('opacity', '0');
        }
        
        // Collect all selected visible department IDs
        const selectedValues = [];
        $('#deptGrid .dept-option.selected:visible').each(function() {
            selectedValues.push(parseInt($(this).data('value')));
        });
        
        // Update hidden select
        $('#department_ids option').prop('selected', false);
        selectedValues.forEach(function(val) {
            $('#department_ids option[value="' + val + '"]').prop('selected', true);
        });
        
        updateBadge('#deptBadge', selectedValues.length);
        updateSteps();
        filterChannelsByDepartments(selectedValues);
    });

    // Filter channels based on selected departments
    function filterChannelsByDepartments(departmentIds) {
        // Clear channel selections
        $('#channel_ids option').prop('selected', false);
        $('#channelGrid .channel-option').removeClass('selected').hide();
        updateBadge('#channelBadge', 0);
        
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
                }
            });
            
            if (visibleCount > 0) {
                $('#channelGrid').css('display', 'grid');
                $('#channelEmptyState').hide();
                $('#channelCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'background': '#fff', 'border-color': '#10b981' });
                $('#channelCard > div:first').css('background', 'linear-gradient(180deg, #10b981 0%, #059669 100%)');
            } else {
                $('#channelGrid').hide();
                $('#channelEmptyState').show().html(`
                    <div style="width: 60px; height: 60px; margin: 0 auto 12px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                        <i class="mdi mdi-alert-circle-outline" style="font-size: 1.6rem; color: #ef4444;"></i>
                    </div>
                    <p style="font-weight: 600; color: #ef4444; margin: 0 0 4px 0; font-size: 0.9rem;">No Channels Available</p>
                    <p style="color: #94a3b8; font-size: 0.85rem; margin: 0;">No channels are assigned to the selected departments</p>
                `);
                $('#channelCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'background': '#fff', 'border-color': '#10b981' });
            }
        } else {
            // No departments selected - disable channel card
            $('#channelGrid').hide();
            $('#channelEmptyState').show().html(`
                <div style="width: 60px; height: 60px; margin: 0 auto 12px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                    <i class="mdi mdi-forum-outline" style="font-size: 1.6rem; color: #94a3b8;"></i>
                </div>
                <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0; font-size: 0.9rem;">Waiting for Selection</p>
                <p style="color: #94a3b8; font-size: 0.85rem; margin: 0;">Select departments first</p>
            `);
            $('#channelCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
            $('#channelCard > div:first').css('background', '#cbd5e1');
        }
    }

    // Channel selection - simple click handler
    $(document).on('click', '.channel-option', function() {
        if (!$(this).is(':visible')) return;
        
        $(this).toggleClass('selected');
        // Update aria-pressed for accessibility
        $(this).attr('aria-pressed', $(this).hasClass('selected'));
        
        // Update visual styles directly
        if ($(this).hasClass('selected')) {
            $(this).find('.custom-checkbox').css({
                'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'border-color': 'transparent'
            });
            $(this).find('.check-icon').css('opacity', '1');
        } else {
            $(this).find('.custom-checkbox').css({
                'background': 'transparent',
                'border-color': '#cbd5e1'
            });
            $(this).find('.check-icon').css('opacity', '0');
        }
        
        // Collect all selected visible channel IDs
        const selectedValues = [];
        $('#channelGrid .channel-option.selected:visible').each(function() {
            selectedValues.push(parseInt($(this).data('value')));
        });
        
        // Update hidden select
        $('#channel_ids option').prop('selected', false);
        selectedValues.forEach(function(val) {
            $('#channel_ids option[value="' + val + '"]').prop('selected', true);
        });
        
        updateBadge('#channelBadge', selectedValues.length);
        updateSteps();
    });

    updateSteps();
});

// Phone number validation
const phoneInput = document.getElementById('phone');
const form = document.querySelector('form');

if (phoneInput) {
    phoneInput.addEventListener('input', function() {
        const value = this.value;
        const regex = /^[0-9+\-\s()]*$/;

        if (value && !regex.test(value)) {
            this.setCustomValidity('Only numbers, plus (+), minus (-), spaces, and parentheses allowed.');
            this.classList.add('is-invalid');
        } else {
            this.setCustomValidity('');
            this.classList.remove('is-invalid');
        }
    });

    form.addEventListener('submit', function(e) {
        const value = phoneInput.value;
        if (value) {
            const regex = /^[0-9+\-\s()]+$/;

            if (!regex.test(value)) {
                e.preventDefault();
                phoneInput.classList.add('is-invalid');
                phoneInput.focus();

                let errorDiv = phoneInput.parentNode.querySelector('.invalid-feedback');
                if (!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.className = 'invalid-feedback';
                    errorDiv.style.display = 'block';
                    phoneInput.parentNode.appendChild(errorDiv);
                }
                errorDiv.textContent = 'Phone number can only contain numbers, plus (+), minus (-), spaces, and parentheses. Special characters are not allowed.';
            }
        }
    });
}
</script>
@endpush
