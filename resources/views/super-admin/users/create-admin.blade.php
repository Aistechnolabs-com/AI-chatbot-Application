@extends('layouts.master')

@section('title', 'Create Admin')

@push('css')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    /* ============================================
       SELECT2 ENHANCEMENTS
       ============================================ */
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 46px;
        border-radius: 10px;
        border: 2px solid #e2e8f0;
        transition: all 0.2s ease;
    }

    .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    .select2-container--bootstrap-5.select2-container--open .select2-selection {
        border-color: #667eea;
        box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    }

    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        color: #fff;
        border-radius: 6px;
        padding: 5px 10px;
        font-weight: 500;
        font-size: 0.85rem;
        margin: 4px;
    }

    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove {
        color: rgba(255,255,255,0.8);
        margin-right: 6px;
    }

    .select2-container--bootstrap-5 .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #fff;
        background: rgba(255,255,255,0.2);
        border-radius: 50%;
    }

    .select2-dropdown {
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        overflow: hidden;
    }

    .select2-results__option--highlighted {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    }

    /* ============================================
       ACCESS CONFIGURATION MAIN CARD
       ============================================ */
    .access-config-card {
        background: #fff;
        border: none;
        border-radius: 20px;
        padding: 0;
        margin-bottom: 28px;
        overflow: hidden;
        box-shadow:
            0 4px 6px -1px rgba(0, 0, 0, 0.05),
            0 10px 20px -5px rgba(0, 0, 0, 0.05),
            0 25px 50px -12px rgba(102, 126, 234, 0.15);
    }

    .access-config-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
        padding: 24px 28px;
        display: flex;
        align-items: center;
        gap: 16px;
        position: relative;
        overflow: hidden;
    }

    .access-config-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        border-radius: 50%;
    }

    .access-config-header::after {
        content: '';
        position: absolute;
        bottom: -30%;
        left: 10%;
        width: 200px;
        height: 200px;
        background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
        border-radius: 50%;
    }

    .access-config-header h5 {
        margin: 0;
        font-weight: 700;
        font-size: 1.2rem;
        letter-spacing: -0.02em;
        position: relative;
        z-index: 1;
    }

    .access-config-header small {
        opacity: 0.9;
        font-weight: 400;
    }

    .access-config-header .header-icon {
        width: 48px;
        height: 48px;
        background: rgba(255,255,255,0.2);
        backdrop-filter: blur(10px);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        position: relative;
        z-index: 1;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .access-config-body {
        padding: 28px;
        background: linear-gradient(180deg, #f8fafc 0%, #fff 100%);
    }

    /* ============================================
       STEP INDICATOR - PREMIUM VERSION
       ============================================ */
    .access-steps {
        display: flex;
        justify-content: center;
        align-items: flex-start;
        margin-bottom: 32px;
        padding: 20px;
        background: #fff;
        border-radius: 16px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        position: relative;
    }

    .step-connector {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 55%;
        height: 4px;
        background: #e2e8f0;
        border-radius: 2px;
        z-index: 0;
    }

    .step-connector-progress {
        height: 100%;
        background: linear-gradient(90deg, #10b981 0%, #667eea 100%);
        border-radius: 2px;
        width: 0%;
        transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .step-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        z-index: 1;
        flex: 1;
        max-width: 140px;
    }

    .step-circle {
        width: 52px;
        height: 52px;
        border-radius: 50%;
        background: #fff;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 10px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 3px solid #e2e8f0;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        position: relative;
    }

    .step-circle::after {
        content: '';
        position: absolute;
        inset: -6px;
        border-radius: 50%;
        border: 2px dashed transparent;
        transition: all 0.3s ease;
    }

    .step-item.active .step-circle {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: #fff;
        border-color: transparent;
        transform: scale(1.1);
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
    }

    .step-item.active .step-circle::after {
        border-color: rgba(102, 126, 234, 0.3);
        animation: pulse-ring 2s ease-out infinite;
    }

    @keyframes pulse-ring {
        0% { transform: scale(1); opacity: 1; }
        100% { transform: scale(1.3); opacity: 0; }
    }

    .step-item.completed .step-circle {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: #fff;
        border-color: transparent;
        box-shadow: 0 6px 20px rgba(16, 185, 129, 0.35);
    }

    .step-item.completed .step-circle::before {
        content: '✓';
        font-size: 1.3rem;
    }

    .step-item.completed .step-circle span {
        display: none;
    }

    .step-label {
        font-size: 0.85rem;
        color: #64748b;
        font-weight: 600;
        text-align: center;
        transition: all 0.3s ease;
    }

    .step-item.active .step-label {
        color: #667eea;
        font-weight: 700;
    }

    .step-item.completed .step-label {
        color: #10b981;
    }

    /* ============================================
       SELECTION CARDS - REFINED
       ============================================ */
    .selection-card {
        background: #fff;
        border-radius: 16px;
        padding: 24px;
        margin-bottom: 16px;
        border: 2px solid #e2e8f0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .selection-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #e2e8f0;
        transition: all 0.3s ease;
    }

    .selection-card:not(.disabled-card):hover {
        border-color: #c7d2fe;
        box-shadow: 0 8px 30px rgba(102, 126, 234, 0.12);
        transform: translateY(-2px);
    }

    .selection-card:not(.disabled-card):hover::before {
        background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
    }

    .selection-card.disabled-card {
        opacity: 0.55;
        background: #f8fafc;
        pointer-events: none;
    }

    .selection-card.disabled-card::before {
        background: #cbd5e1;
    }

    .selection-card.active-card {
        border-color: #667eea;
        box-shadow: 0 8px 30px rgba(102, 126, 234, 0.15);
    }

    .selection-card.active-card::before {
        background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
    }

    .selection-card-header {
        display: flex;
        align-items: center;
        gap: 14px;
        margin-bottom: 18px;
    }

    .selection-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.3rem;
        color: #fff;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        flex-shrink: 0;
    }

    .selection-icon.company-icon {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    }

    .selection-icon.department-icon {
        background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
    }

    .selection-icon.channel-icon {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }

    .selection-title {
        margin: 0;
        font-weight: 700;
        font-size: 1.05rem;
        color: #1e293b;
        letter-spacing: -0.01em;
    }

    .selection-title .text-danger {
        margin-left: 2px;
    }

    .selection-badge {
        margin-left: auto;
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        color: #64748b;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
        transition: all 0.3s ease;
    }

    .selection-badge::before {
        content: '';
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #94a3b8;
        transition: all 0.3s ease;
    }

    .selection-badge.has-selection {
        background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
        color: #166534;
    }

    .selection-badge.has-selection::before {
        background: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
    }

    .selection-help {
        font-size: 0.85rem;
        color: #64748b;
        margin-top: 14px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
        padding: 12px 14px;
        background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
        border-radius: 10px;
        line-height: 1.5;
    }

    .selection-help i {
        color: #667eea;
        font-size: 1rem;
        margin-top: 1px;
        flex-shrink: 0;
    }

    /* ============================================
       LOADING STATE - REFINED
       ============================================ */
    .loading-overlay {
        display: none;
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255,255,255,0.9);
        backdrop-filter: blur(4px);
        border-radius: 16px;
        z-index: 10;
        justify-content: center;
        align-items: center;
        flex-direction: column;
        gap: 12px;
    }

    .loading-overlay.show {
        display: flex;
    }

    .spinner {
        width: 36px;
        height: 36px;
        border: 3px solid #e2e8f0;
        border-top-color: #667eea;
        border-radius: 50%;
        animation: spin 0.7s linear infinite;
    }

    .loading-text {
        font-size: 0.85rem;
        color: #64748b;
        font-weight: 500;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* ============================================
       EMPTY STATE - ENHANCED
       ============================================ */
    .empty-state {
        text-align: center;
        padding: 32px 20px;
        color: #94a3b8;
    }

    .empty-state-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 16px;
        background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .empty-state-icon i {
        font-size: 1.8rem;
        color: #94a3b8;
    }

    .empty-state-title {
        font-weight: 600;
        color: #64748b;
        margin-bottom: 4px;
    }

    .empty-state-text {
        font-size: 0.9rem;
        color: #94a3b8;
    }

    /* ============================================
       INFO ALERT - PREMIUM
       ============================================ */
    .info-alert-modern {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border: 1px solid #bfdbfe;
        border-radius: 16px;
        padding: 20px 24px;
        margin-bottom: 24px;
        position: relative;
        overflow: hidden;
    }

    .info-alert-modern::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, #3b82f6 0%, #1d4ed8 100%);
    }

    .info-alert-modern .alert-title {
        font-weight: 700;
        color: #1e40af;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1rem;
    }

    .info-alert-modern .alert-title i {
        font-size: 1.2rem;
    }

    .info-alert-modern ul {
        margin: 0;
        padding-left: 0;
        list-style: none;
        color: #1e3a5f;
    }

    .info-alert-modern li {
        margin-bottom: 8px;
        padding-left: 24px;
        position: relative;
        line-height: 1.5;
    }

    .info-alert-modern li::before {
        content: '✓';
        position: absolute;
        left: 0;
        color: #3b82f6;
        font-weight: 700;
    }

    .info-alert-modern li:last-child {
        margin-bottom: 0;
    }

    /* ============================================
       RESPONSIVE ADJUSTMENTS
       ============================================ */
    @media (max-width: 768px) {
        .access-config-header {
            padding: 20px;
        }

        .access-config-body {
            padding: 20px;
        }

        .step-connector {
            width: 60%;
        }

        .step-circle {
            width: 44px;
            height: 44px;
            font-size: 1rem;
        }

        .selection-card {
            padding: 18px;
        }

        .selection-icon {
            width: 40px;
            height: 40px;
            font-size: 1.1rem;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Create Admin</h4>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-header">
                    <h4 class="header-title">Admin Information</h4>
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

                    <form action="{{ route('super-admin.users.store-admin') }}" method="POST" id="createAdminForm">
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
                        <div style="background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 10px 40px rgba(102, 126, 234, 0.15), 0 4px 12px rgba(0,0,0,0.05); margin-bottom: 28px;">
                            <!-- Header -->
                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 28px 32px; position: relative; overflow: hidden;">
                                <div style="position: absolute; top: -60%; right: -15%; width: 350px; height: 350px; background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%); border-radius: 50%;"></div>
                                <div style="position: absolute; bottom: -50%; left: 5%; width: 250px; height: 250px; background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%); border-radius: 50%;"></div>
                                <div style="display: flex; align-items: center; gap: 18px; position: relative; z-index: 1;">
                                    <div style="width: 56px; height: 56px; background: rgba(255,255,255,0.2); backdrop-filter: blur(10px); border-radius: 16px; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 24px rgba(0,0,0,0.15);">
                                        <i class="mdi mdi-shield-key" style="font-size: 1.6rem; color: #fff;"></i>
                                    </div>
                                    <div>
                                        <h5 style="margin: 0; font-weight: 700; font-size: 1.35rem; color: #fff; letter-spacing: -0.02em;">Access Configuration</h5>
                                        <p style="margin: 4px 0 0 0; color: rgba(255,255,255,0.85); font-size: 0.95rem;">Define what this admin can access in the system</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Body -->
                            <div style="padding: 32px; background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);">

                                <!-- Step Progress Indicator -->
                                <div style="background: #fff; border-radius: 20px; padding: 24px 32px; margin-bottom: 28px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); border: 1px solid #e2e8f0;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; position: relative;">
                                        <!-- Progress Line Background -->
                                        <div style="position: absolute; top: 24px; left: 80px; right: 80px; height: 4px; background: #e2e8f0; border-radius: 2px; z-index: 0;"></div>
                                        <!-- Progress Line Active -->
                                        <div id="stepProgressLine" style="position: absolute; top: 24px; left: 80px; height: 4px; background: linear-gradient(90deg, #10b981 0%, #667eea 100%); border-radius: 2px; z-index: 1; width: 0%; transition: width 0.5s ease;"></div>

                                        <!-- Step 1 -->
                                        <div id="step1" class="step-indicator active" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 52px; height: 52px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4); border: 4px solid #fff; transition: all 0.4s ease;">
                                                <span>1</span>
                                            </div>
                                            <span style="margin-top: 10px; font-weight: 700; font-size: 0.9rem; color: #667eea;">Companies</span>
                                        </div>

                                        <!-- Step 2 -->
                                        <div id="step2" class="step-indicator" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 52px; height: 52px; border-radius: 50%; background: #fff; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 4px solid #e2e8f0; transition: all 0.4s ease;">
                                                <span>2</span>
                                            </div>
                                            <span style="margin-top: 10px; font-weight: 600; font-size: 0.9rem; color: #94a3b8;">Departments</span>
                                        </div>

                                        <!-- Step 3 -->
                                        <div id="step3" class="step-indicator" style="display: flex; flex-direction: column; align-items: center; position: relative; z-index: 2; flex: 1;">
                                            <div class="step-num" style="width: 52px; height: 52px; border-radius: 50%; background: #fff; color: #94a3b8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); border: 4px solid #e2e8f0; transition: all 0.4s ease;">
                                                <span>3</span>
                                            </div>
                                            <span style="margin-top: 10px; font-weight: 600; font-size: 0.9rem; color: #94a3b8;">Channels</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Companies Selection Card -->
                                <div id="companyCard" style="background: #fff; border-radius: 18px; padding: 26px; margin-bottom: 18px; border: 2px solid #667eea; box-shadow: 0 8px 24px rgba(102, 126, 234, 0.12); position: relative; overflow: hidden; transition: all 0.3s ease;">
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

                                    <!-- Custom Checkbox Grid for Companies -->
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

                                    <!-- Loading Overlay -->
                                    <div id="deptLoading" style="display: none; position: absolute; inset: 0; background: rgba(255,255,255,0.92); backdrop-filter: blur(4px); z-index: 10; justify-content: center; align-items: center; flex-direction: column; gap: 12px; border-radius: 16px;">
                                        <div style="width: 40px; height: 40px; border: 4px solid #e2e8f0; border-top-color: #8b5cf6; border-radius: 50%; animation: spin 0.7s linear infinite;"></div>
                                        <span style="font-size: 0.9rem; color: #64748b; font-weight: 500;">Loading departments...</span>
                                    </div>

                                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                                        <div style="width: 50px; height: 50px; border-radius: 14px; background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 16px rgba(139, 92, 246, 0.35);">
                                            <i class="mdi mdi-domain" style="font-size: 1.4rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1.1rem; color: #1e293b;">Select Departments <span style="color: #ef4444;">*</span></h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: #64748b;">Choose departments from selected companies</p>
                                        </div>
                                        <div id="deptBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 8px 16px; border-radius: 24px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                            <span style="width: 10px; height: 10px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>

                                    <select class="form-select" id="department_ids" name="department_ids[]" multiple required style="display: none;"></select>

                                    <!-- Empty State -->
                                    <div id="deptEmptyState" style="text-align: center; padding: 40px 20px;">
                                        <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-arrow-up-circle-outline" style="font-size: 2rem; color: #94a3b8;"></i>
                                        </div>
                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0;">Waiting for Selection</p>
                                        <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Please select companies first to load departments</p>
                                    </div>

                                    <!-- Department Grid (hidden initially) -->
                                    <div id="deptGrid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px;"></div>
                                    @error('department_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror

                                    <div style="display: flex; align-items: flex-start; gap: 10px; margin-top: 18px; padding: 14px 16px; background: linear-gradient(135deg, #faf5ff 0%, #f3e8ff 100%); border-radius: 12px;">
                                        <i class="mdi mdi-information-outline" style="color: #8b5cf6; font-size: 1.1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.9rem; color: #6b21a8; line-height: 1.5;">Channels will automatically filter based on your department selection.</span>
                                    </div>
                                </div>

                                <!-- Channels Selection Card -->
                                <div id="channelCard" style="background: #f8fafc; border-radius: 18px; padding: 26px; border: 2px solid #e2e8f0; position: relative; overflow: hidden; opacity: 0.6; pointer-events: none; transition: all 0.3s ease;">
                                    <div style="position: absolute; top: 0; left: 0; width: 5px; height: 100%; background: #cbd5e1;"></div>

                                    <!-- Loading Overlay -->
                                    <div id="channelLoading" style="display: none; position: absolute; inset: 0; background: rgba(255,255,255,0.92); backdrop-filter: blur(4px); z-index: 10; justify-content: center; align-items: center; flex-direction: column; gap: 12px; border-radius: 16px;">
                                        <div style="width: 40px; height: 40px; border: 4px solid #e2e8f0; border-top-color: #10b981; border-radius: 50%; animation: spin 0.7s linear infinite;"></div>
                                        <span style="font-size: 0.9rem; color: #64748b; font-weight: 500;">Loading channels...</span>
                                    </div>

                                    <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 20px;">
                                        <div style="width: 50px; height: 50px; border-radius: 14px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); display: flex; align-items: center; justify-content: center; box-shadow: 0 6px 16px rgba(16, 185, 129, 0.35);">
                                            <i class="mdi mdi-forum" style="font-size: 1.4rem; color: #fff;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <h6 style="margin: 0; font-weight: 700; font-size: 1.1rem; color: #1e293b;">Select Channels</h6>
                                            <p style="margin: 2px 0 0 0; font-size: 0.85rem; color: #64748b;">Choose specific communication channels</p>
                                        </div>
                                        <div id="channelBadge" style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); color: #64748b; padding: 8px 16px; border-radius: 24px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                            <span style="width: 10px; height: 10px; border-radius: 50%; background: #94a3b8;"></span>
                                            <span class="badge-text">0 selected</span>
                                        </div>
                                    </div>

                                    <select class="form-select" id="channel_ids" name="channel_ids[]" multiple style="display: none;"></select>

                                    <!-- Empty State -->
                                    <div id="channelEmptyState" style="text-align: center; padding: 40px 20px;">
                                        <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            <i class="mdi mdi-forum-outline" style="font-size: 2rem; color: #94a3b8;"></i>
                                        </div>
                                        <p style="font-weight: 600; color: #64748b; margin: 0 0 4px 0;">Waiting for Selection</p>
                                        <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Please select departments first to load available channels</p>
                                    </div>

                                    <!-- Channel Grid (hidden initially) -->
                                    <div id="channelGrid" style="display: none; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 12px;"></div>
                                    @error('channel_ids')
                                        <div style="color: #ef4444; font-size: 0.85rem; margin-top: 10px;">{{ $message }}</div>
                                    @enderror

                                    <div style="display: flex; align-items: flex-start; gap: 10px; margin-top: 18px; padding: 14px 16px; background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%); border-radius: 12px;">
                                        <i class="mdi mdi-information-outline" style="color: #059669; font-size: 1.1rem; margin-top: 1px;"></i>
                                        <span style="font-size: 0.9rem; color: #065f46; line-height: 1.5;">Leave empty to grant access to all channels in the selected departments.</span>
                                    </div>
                                </div>

                            </div>
                        </div>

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
                        </style>

                        <div class="info-alert-modern">
                            <div class="alert-title">
                                <i class="mdi mdi-shield-check"></i>
                                Admin Permissions
                            </div>
                            <ul>
                                <li>Create and manage agents under them</li>
                                <li>Access only the selected channels</li>
                                <li>Assign channel access to agents (from their accessible channels)</li>
                                <li>Manage conversations and contacts in their channels</li>
                                <li>View reports and analytics</li>
                            </ul>
                        </div>

                        <div class="d-flex justify-content-end gap-2 flex-wrap">
                            <a href="{{ route('super-admin.users.index') }}" class="btn btn-secondary">
                                <i class="mdi mdi-arrow-left me-1"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="mdi mdi-account-plus me-1"></i> Create Admin
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {

    // ============================================
    // CUSTOM CHECKBOX SELECTION SYSTEM
    // ============================================

    // Update badge display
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
            }).find('span').show();
            $(this).find('span:last').css({ 'color': '#94a3b8', 'font-weight': '600' });
        });

        // Step 1 - Companies
        if (companyCount > 0) {
            $('#step1 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 6px 20px rgba(16, 185, 129, 0.35)'
            }).html('<i class="mdi mdi-check" style="font-size: 1.4rem;"></i>');
            $('#step1 span:last').css({ 'color': '#10b981', 'font-weight': '700' });

            $('#step2 .step-num').css({
                'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 8px 24px rgba(102, 126, 234, 0.4)'
            });
            $('#step2 span:last').css({ 'color': '#667eea', 'font-weight': '700' });
            progress = 33;
        } else {
            $('#step1 .step-num').css({
                'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 8px 24px rgba(102, 126, 234, 0.4)'
            }).html('<span>1</span>');
            $('#step1 span:last').css({ 'color': '#667eea', 'font-weight': '700' });
        }

        // Step 2 - Departments
        if (deptCount > 0) {
            $('#step2 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 6px 20px rgba(16, 185, 129, 0.35)'
            }).html('<i class="mdi mdi-check" style="font-size: 1.4rem;"></i>');
            $('#step2 span:last').css({ 'color': '#10b981', 'font-weight': '700' });

            $('#step3 .step-num').css({
                'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 8px 24px rgba(102, 126, 234, 0.4)'
            });
            $('#step3 span:last').css({ 'color': '#667eea', 'font-weight': '700' });
            progress = 66;
        }

        // Step 3 - Channels
        if (channelCount > 0) {
            $('#step3 .step-num').css({
                'background': 'linear-gradient(135deg, #10b981 0%, #059669 100%)',
                'color': '#fff',
                'border-color': 'transparent',
                'box-shadow': '0 6px 20px rgba(16, 185, 129, 0.35)'
            }).html('<i class="mdi mdi-check" style="font-size: 1.4rem;"></i>');
            $('#step3 span:last').css({ 'color': '#10b981', 'font-weight': '700' });
            progress = 100;
        }

        // Animate the progress bar
        $('#stepProgressLine').css('width', progress + '%');
    }

    // ============================================
    // COMPANY SELECTION
    // ============================================

    $('#companyGrid').on('click', '.company-option', function() {
        $(this).toggleClass('selected');

        // Sync with hidden select
        const selectedValues = [];
        $('#companyGrid .company-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });

        $('#company_ids').val(selectedValues);
        updateBadge('#companyBadge', selectedValues.length);
        updateSteps();

        // Load departments
        loadDepartments(selectedValues);
    });

    function loadDepartments(companyIds) {
        // Reset departments and channels
        $('#department_ids').val([]);
        $('#channel_ids').val([]);
        $('#deptGrid').hide().empty();
        $('#channelGrid').hide().empty();
        $('#deptEmptyState').show();
        $('#channelEmptyState').show();
        updateBadge('#deptBadge', 0);
        updateBadge('#channelBadge', 0);

        // Reset card states
        $('#departmentCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
        $('#departmentCard > div:first').css('background', '#cbd5e1');
        $('#channelCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
        $('#channelCard > div:first').css('background', '#cbd5e1');

        if (companyIds && companyIds.length > 0) {
            $('#deptLoading').css('display', 'flex');

            $.ajax({
                url: '{{ route("super-admin.api.user-access.departments-by-companies") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    company_ids: companyIds
                },
                success: function(response) {
                    $('#deptLoading').css('display', 'none');
                    if (response.success && response.departments.length > 0) {
                        let gridHtml = '';
                        let selectHtml = '';
                        response.departments.forEach(function(dept) {
                            const companyName = dept.company ? dept.company.company_name : '';
                            gridHtml += `
                                <label class="dept-option" data-value="${dept.id}" style="display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 12px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                    <div class="custom-checkbox" style="width: 24px; height: 24px; border-radius: 8px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                        <i class="mdi mdi-check" style="color: #fff; font-size: 14px; opacity: 0; transition: opacity 0.2s ease;"></i>
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <span style="font-weight: 600; color: #334155; font-size: 0.95rem; display: block;">${dept.department_name}</span>
                                        <span style="font-size: 0.8rem; color: #94a3b8;">${companyName}</span>
                                    </div>
                                </label>`;
                            selectHtml += `<option value="${dept.id}">${dept.department_name} (${companyName})</option>`;
                        });

                        $('#department_ids').html(selectHtml);
                        $('#deptGrid').html(gridHtml).css('display', 'grid');
                        $('#deptEmptyState').hide();

                        // Enable department card
                        $('#departmentCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'background': '#fff', 'border-color': '#8b5cf6' });
                        $('#departmentCard > div:first').css('background', 'linear-gradient(180deg, #8b5cf6 0%, #6d28d9 100%)');
                    } else {
                        $('#deptEmptyState').html(`
                            <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="mdi mdi-alert-circle-outline" style="font-size: 2rem; color: #ef4444;"></i>
                            </div>
                            <p style="font-weight: 600; color: #ef4444; margin: 0 0 4px 0;">No Departments Found</p>
                            <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Selected companies don't have any departments</p>
                        `);
                    }
                },
                error: function(xhr) {
                    $('#deptLoading').css('display', 'none');
                    console.error('Error fetching departments:', xhr);
                }
            });
        }
    }

    // ============================================
    // DEPARTMENT SELECTION
    // ============================================

    $(document).on('click', '.dept-option', function() {
        $(this).toggleClass('selected');

        const selectedValues = [];
        $('#deptGrid .dept-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });

        $('#department_ids').val(selectedValues);
        updateBadge('#deptBadge', selectedValues.length);
        updateSteps();

        // Load channels
        loadChannels(selectedValues);
    });

    function loadChannels(departmentIds) {
        // Reset channels
        $('#channel_ids').val([]);
        $('#channelGrid').hide().empty();
        $('#channelEmptyState').show();
        updateBadge('#channelBadge', 0);

        // Reset channel card
        $('#channelCard').css({ 'opacity': '0.6', 'pointer-events': 'none', 'background': '#f8fafc', 'border-color': '#e2e8f0' });
        $('#channelCard > div:first').css('background', '#cbd5e1');

        if (departmentIds && departmentIds.length > 0) {
            $('#channelLoading').css('display', 'flex');

            $.ajax({
                url: '{{ route("super-admin.api.user-access.channels-by-departments") }}',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    department_ids: departmentIds
                },
                success: function(response) {
                    $('#channelLoading').css('display', 'none');
                    if (response.success && response.channels.length > 0) {
                        let gridHtml = '';
                        let selectHtml = '';
                        response.channels.forEach(function(channel) {
                            const typeLabel = channel.type.charAt(0).toUpperCase() + channel.type.slice(1);
                            const shortCode = channel.short_code ? channel.short_code : '';
                            const typeIcon = getChannelIcon(channel.type);
                            const typeColor = getChannelColor(channel.type);

                            gridHtml += `
                                <label class="channel-option" data-value="${channel.id}" style="display: flex; align-items: center; gap: 12px; padding: 14px 18px; background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 12px; cursor: pointer; transition: all 0.25s ease; user-select: none;">
                                    <div class="custom-checkbox" style="width: 24px; height: 24px; border-radius: 8px; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease; flex-shrink: 0;">
                                        <i class="mdi mdi-check" style="color: #fff; font-size: 14px; opacity: 0; transition: opacity 0.2s ease;"></i>
                                    </div>
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: ${typeColor}; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="mdi ${typeIcon}" style="color: #fff; font-size: 1rem;"></i>
                                    </div>
                                    <div style="flex: 1; min-width: 0;">
                                        <span style="font-weight: 600; color: #334155; font-size: 0.95rem; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${channel.name}</span>
                                        <span style="font-size: 0.8rem; color: #94a3b8;">${typeLabel} ${shortCode ? '• ' + shortCode : ''}</span>
                                    </div>
                                </label>`;
                            selectHtml += `<option value="${channel.id}">${channel.name} [${typeLabel}]</option>`;
                        });

                        $('#channel_ids').html(selectHtml);
                        $('#channelGrid').html(gridHtml).css('display', 'grid');
                        $('#channelEmptyState').hide();

                        // Enable channel card
                        $('#channelCard').css({ 'opacity': '1', 'pointer-events': 'auto', 'background': '#fff', 'border-color': '#10b981' });
                        $('#channelCard > div:first').css('background', 'linear-gradient(180deg, #10b981 0%, #059669 100%)');
                    } else {
                        $('#channelEmptyState').html(`
                            <div style="width: 72px; height: 72px; margin: 0 auto 16px; background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                <i class="mdi mdi-alert-circle-outline" style="font-size: 2rem; color: #ef4444;"></i>
                            </div>
                            <p style="font-weight: 600; color: #ef4444; margin: 0 0 4px 0;">No Channels Found</p>
                            <p style="color: #94a3b8; font-size: 0.9rem; margin: 0;">Selected departments don't have any channels</p>
                        `);
                    }
                },
                error: function(xhr) {
                    $('#channelLoading').css('display', 'none');
                    console.error('Error fetching channels:', xhr);
                }
            });
        }
    }

    // ============================================
    // CHANNEL SELECTION
    // ============================================

    $(document).on('click', '.channel-option', function() {
        $(this).toggleClass('selected');

        const selectedValues = [];
        $('#channelGrid .channel-option.selected').each(function() {
            selectedValues.push($(this).data('value'));
        });

        $('#channel_ids').val(selectedValues);
        updateBadge('#channelBadge', selectedValues.length);
        updateSteps();
    });

    // Helper functions for channel icons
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

    // Initial state
    updateSteps();
});
</script>
@endpush
