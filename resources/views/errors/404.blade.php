@extends('layouts.master')

@section('title', 'Page Not Found')

@section('content')
<div class="container-fluid d-flex align-items-center justify-content-center" style="min-height: 70vh;">
    <div class="row w-100">
        <div class="col-12">
            <div class="card border-0 shadow-lg">
                <div class="card-body text-center py-5">
                    <!-- Error Icon -->
                    <div class="mb-4">
                        <div class="error-icon-wrapper mx-auto" style="width: 150px; height: 150px; position: relative;">
                            <div class="pulse-ring-warning"></div>
                            <div class="error-icon bg-warning text-white rounded-circle d-flex align-items-center justify-content-center" 
                                 style="width: 150px; height: 150px; position: relative; z-index: 2;">
                                <i class="mdi mdi-file-question-outline" style="font-size: 80px;"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Error Code -->
                    <h1 class="display-1 fw-bold text-warning mb-3" style="font-size: 6rem;">404</h1>
                    
                    <!-- Error Title -->
                    <h2 class="h3 fw-bold text-dark mb-3">Page Not Found</h2>
                    
                    <!-- Error Message -->
                    <p class="text-muted mb-4 px-3" style="max-width: 600px; margin: 0 auto;">
                        <i class="mdi mdi-alert-circle-outline me-2"></i>
                        The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.
                    </p>

                    <!-- Action Buttons -->
                    <div class="mt-5 d-flex flex-wrap gap-3 justify-content-center">
                        <a href="javascript:history.back()" class="btn btn-outline-secondary btn-lg">
                            <i class="mdi mdi-arrow-left me-2"></i> Go Back
                        </a>
                        <a href="{{ route('dashboard') }}" class="btn btn-warning btn-lg text-white">
                            <i class="mdi mdi-home me-2"></i> Go to Dashboard
                        </a>
                    </div>

                    <!-- Help Text -->
                    <div class="mt-5 pt-4 border-top">
                        <p class="text-muted small mb-2">
                            <i class="mdi mdi-help-circle-outline me-1"></i>
                            Need help?
                        </p>
                        <p class="text-muted small">
                            Contact your system administrator or 
                            <a href="mailto:support@example.com" class="text-decoration-none">support team</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Pulse animation for error icon */
    @keyframes pulse-warning {
        0% {
            transform: scale(0.95);
            opacity: 0.7;
        }
        50% {
            transform: scale(1);
            opacity: 1;
        }
        100% {
            transform: scale(0.95);
            opacity: 0.7;
        }
    }

    .error-icon {
        animation: pulse-warning 2s ease-in-out infinite;
        box-shadow: 0 10px 30px rgba(255, 193, 7, 0.3);
    }

    /* Pulse ring animation */
    @keyframes pulse-ring-warning {
        0% {
            transform: scale(0.8);
            opacity: 1;
        }
        100% {
            transform: scale(1.4);
            opacity: 0;
        }
    }

    .pulse-ring-warning {
        position: absolute;
        top: 0;
        left: 0;
        width: 150px;
        height: 150px;
        border: 3px solid #ffc107;
        border-radius: 50%;
        animation: pulse-ring-warning 2s cubic-bezier(0.215, 0.61, 0.355, 1) infinite;
        z-index: 1;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .display-1 {
            font-size: 4rem !important;
        }
        
        .error-icon-wrapper {
            width: 120px !important;
            height: 120px !important;
        }
        
        .error-icon {
            width: 120px !important;
            height: 120px !important;
        }
        
        .error-icon i {
            font-size: 60px !important;
        }
        
        .pulse-ring-warning {
            width: 120px !important;
            height: 120px !important;
        }
        
        .btn-lg {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
    }

    @media (max-width: 576px) {
        .display-1 {
            font-size: 3rem !important;
        }
        
        .h3 {
            font-size: 1.5rem !important;
        }
        
        .card-body {
            padding: 2rem 1rem !important;
        }
    }

    /* Button hover effects */
    .btn {
        transition: all 0.3s ease;
    }

    .btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
</style>
@endsection

