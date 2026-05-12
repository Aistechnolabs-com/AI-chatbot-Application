<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <!-- Required meta tags -->
    <meta charset="utf-8">
    <!-- <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no"> -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Laravel')) - AIS CCP</title>

    <!-- PWA Meta Tags -->
    @laravelPWA

    <!-- plugins:css -->
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/ti-icons/css/themify-icons.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}?v={{ time() }}">
    <!-- endinject -->

    <!-- Plugin css for this page -->
    <link rel="stylesheet"
        href="{{ asset('assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.css') }}?v={{ time() }}">
    <!-- End plugin css for this page -->

    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <!-- Layout styles -->
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ time() }}">
    <!-- End layout styles -->
    <link rel="stylesheet" href="{{ asset('assets/css/notification.css') }}?v={{ time() }}">

    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.png') }}" />

    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    <script>
        window.novuConfig = {
            applicationIdentifier: "{{ $novuAppId }}",
            subscriberId: "{{ Auth::check() ? Auth::id() : '' }}",
            vapidPublicKey: "{{ config('services.novu.vapid_public_key') }}",
            firebaseConfig: {
                apiKey: "{{ config('services.firebase.api_key') }}",
                authDomain: "{{ config('services.firebase.auth_domain') }}",
                projectId: "{{ config('services.firebase.project_id') }}",
                storageBucket: "{{ config('services.firebase.storage_bucket') }}",
                messagingSenderId: "{{ config('services.firebase.messaging_sender_id') }}",
                appId: "{{ config('services.firebase.app_id') }}",
                measurementId: "{{ config('services.firebase.measurement_id') }}"
            }
        };
    </script>
    <!-- Firebase SDK -->
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js"></script>
    <script>
        // Initialize Firebase
        if (window.novuConfig && window.novuConfig.firebaseConfig && window.novuConfig.firebaseConfig.apiKey) {
            firebase.initializeApp(window.novuConfig.firebaseConfig);
            window.messaging = firebase.messaging();
        }
    </script>

    <script src="{{ asset('js/formatting.js') }}?v={{ time() }}"></script>

    @stack('styles')

    <style>
        .navbar .navbar-menu-wrapper .navbar-nav .nav-item.dropdown .dropdown-menu.navbar-dropdown {
            /* box-shadow: 0 4px 6px -2px rgb(255 0 247 / 60%); */
            border-bottom: 2px solid rgb(0 0 0 / 60%);
            ;
        }


        .visible-overflow .dropdown-menu.show {
            position: static !important;
        }

        /* Password Toggle Styles */
        .password-wrapper {
            position: relative;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #667eea;
            font-size: 18px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            transition: color 0.3s ease;
            z-index: 10;
        }

        .password-toggle:hover {
            color: #764ba2;
        }

        .password-wrapper .form-control {
            padding-right: 45px;
        }

        /* iMessage Floating Button Styles */
        .imessage-float-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
            animation: fadeIn 0.5s ease-in;
        }

        .imessage-float-btn a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            background: linear-gradient(135deg, #34C759 0%, #30D158 100%);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            box-shadow: 0 4px 15px rgba(52, 199, 89, 0.4);
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 14px;
        }

        .imessage-float-btn a:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(52, 199, 89, 0.6);
            background: linear-gradient(135deg, #30D158 0%, #34C759 100%);
        }

        .imessage-float-btn i {
            font-size: 20px;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 600px) {
            .paginationList .d-sm-none {
                justify-content: center !important;
            }
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .imessage-float-btn {
                bottom: 20px;
                right: 20px;
            }

            .imessage-float-btn a {
                padding: 10px 16px;
                font-size: 13px;
            }

            .imessage-float-btn a span {
                display: none;
            }

            .imessage-float-btn i {
                font-size: 24px;
            }
        }

        /* Notification Toast Styles */
        .notification-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        }

        .notification-toast {
            background: white;
            border-left: 4px solid #007bff;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            padding: 16px;
            margin-bottom: 10px;
            display: flex;
            gap: 12px;
            animation: slideIn 0.3s ease-out;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .notification-toast:hover {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.25);
            transform: translateX(-5px);
        }

        .notification-toast.success {
            border-left-color: #28a745;
        }

        .notification-toast.info {
            border-left-color: #17a2b8;
        }

        .notification-toast.warning {
            border-left-color: #ffc107;
        }

        .notification-toast.error {
            border-left-color: #dc3545;
        }

        .notification-icon {
            flex-shrink: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            color: #007bff;
            font-size: 18px;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            font-size: 14px;
            color: #333;
            margin-bottom: 4px;
        }

        .notification-message {
            font-size: 13px;
            color: #666;
            line-height: 1.4;
        }

        .notification-time {
            font-size: 11px;
            color: #999;
            margin-top: 4px;
        }

        .notification-close {
            flex-shrink: 0;
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            font-size: 18px;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            transition: all 0.2s ease;
        }

        .notification-close:hover {
            background: #f0f0f0;
            color: #666;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(100%);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideOut {
            from {
                opacity: 1;
                transform: translateX(0);
            }

            to {
                opacity: 0;
                transform: translateX(100%);
            }
        }

        .notification-toast.removing {
            animation: slideOut 0.3s ease-out forwards;
        }

        @media (max-width: 768px) {
            .notification-container {
                right: 10px;
                left: 10px;
                max-width: none;
            }
        }

        /* Desktop layout scroll fix:
           keep sidebar and main panel independently scrollable  Start*/
        @media (min-width: 992px) {

            html,
            body {
                height: 100%;
                overflow: hidden;
            }

            .container-scroller,
            .page-body-wrapper {
                height: 100vh;
                overflow: hidden;
            }

            .sidebar {
                height: calc(100vh - 70px) !important;
                overflow-y: auto !important;
                overflow-x: hidden;
                overscroll-behavior-y: contain;
            }

            .main-panel {
                height: calc(100vh - 70px);
                overflow-y: auto;
                overscroll-behavior-y: contain;
            }
        }

        .nv-button.nv-preferences__button {
            display: none !important;
        }

        /* Hide Preferences tab/panel */
        [data-test-id="preferences-tab"],
        .nv-preferences-container {
            display: none !important;
        }

        /* Desktop layout scroll fix:
           keep sidebar and main panel independently scrollable  End*/

        /* Responsive Fix: Prevent horizontal scroll globally */
        html,
        body {
            overflow-x: hidden;
            position: relative;
            max-width: 100%;
        }

        .container-scroller {
            overflow-x: hidden;
            max-width: 100%;
        }

        /* Novu Inbox Responsive Fix */
        @media (max-width: 576px) {

            /* Target only the main inbox popover, not all popovers (which breaks the three-dot menu) */
            .nv-inbox__popover,
            [data-test-id="inbox-popover"] {
                width: calc(100vw - 20px) !important;
                max-width: calc(100vw - 20px) !important;
                left: 10px !important;
                right: 10px !important;
                margin: 0 auto !important;
                transform: none !important;
                position: fixed !important;
                top: 70px !important;
                /* Adjusted for navbar height */
                z-index: 9999 !important;
            }

            /* Ensure the actions/three-dot menu can still open correctly */
            .nv-dropdown__content,
            [data-test-id="actions-dropdown"] {
                width: auto !important;
                max-width: 250px !important;
                position: absolute !important;
                z-index: 10001 !important;
            }

            /* Hide the popover arrow on mobile to prevent alignment issues */
            .nv-popoverArrow,
            [class*="nv-popoverArrow"] {
                display: none !important;
            }

            /* Ensure the inbox wrapper itself doesn't cause overflow */
            .novu-inbox-wrapper {
                position: static !important;
            }
        }
    </style>
</head>

<body>
    <!-- Notification Container -->
    <div id="notificationContainer" class="notification-container"></div>

    <!-- Session Expiry Modal -->
    <div class="modal fade" id="sessionExpiredModal" tabindex="-1" role="dialog"
        aria-labelledby="sessionExpiredModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-warning text-white">
                    <h5 class="modal-title" id="sessionExpiredModalLabel">
                        <i class="mdi mdi-alert-circle-outline"></i> Session Expired
                    </h5>
                </div>
                <div class="modal-body">
                    <div class="text-center py-3">
                        <i class="mdi mdi-timer-sand" style="font-size: 48px; color: #ffc107;"></i>
                        <p class="mt-3 mb-0">Your session has expired due to inactivity.</p>
                        <p class="text-muted">Please click "Login Again" to continue.</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="sessionExpiredOkButton">
                        <i class="mdi mdi-login"></i> Login Again
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="container-scroller">

        <!-- Navbar -->
        @include('partials.navbar')

        <div class="container-fluid page-body-wrapper">
            <!-- Sidebar -->
            @include('partials.sidebar')

            <!-- Main Panel -->
            <div class="main-panel">
                <div class="content-wrapper">
                    @php
                        $breadcrumbs = $breadcrumbs ?? \App\Support\Breadcrumbs::fromRequest();
                    @endphp
                    @if(!empty($breadcrumbs))
                        <x-breadcrumbs :items="$breadcrumbs" class="mb-0" />
                    @endif
                    @yield('content')
                </div>

                <!-- Footer -->
                @include('partials.footer')
            </div>
        </div>
    </div>
    {{--
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
        integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script> --}}

    <!-- plugins:js -->
    <script src="{{ asset('assets/vendors/js/vendor.bundle.base.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.cookie.js') }}"></script>
    <!-- endinject -->

    <!-- Plugin js for this page -->
    <script src="{{ asset('assets/vendors/chart.js/chart.umd.js') }}"></script>
    <script src="{{ asset('assets/vendors/bootstrap-datepicker/bootstrap-datepicker.min.js') }}"></script>
    <!-- End plugin js for this page -->

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom js for this page -->
    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
    <script src="{{ asset('assets/js/off-canvas.js') }}"></script>
    <script src="{{ asset('assets/js/hoverable-collapse.js') }}"></script>
    <script src="{{ asset('assets/js/misc.js') }}"></script>
    <!-- End custom js for this page -->

    <!-- Password Toggle Functionality -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Function to setup password toggle for a specific field
            function setupPasswordToggle(toggleId, inputId, iconId) {
                const toggleBtn = document.getElementById(toggleId);
                const inputField = document.getElementById(inputId);
                const icon = document.getElementById(iconId);

                if (toggleBtn && inputField && icon) {
                    toggleBtn.addEventListener('click', function () {
                        const type = inputField.getAttribute('type') === 'password' ? 'text' : 'password';
                        inputField.setAttribute('type', type);

                        if (type === 'text') {
                            icon.classList.remove('mdi-eye-outline');
                            icon.classList.add('mdi-eye-off-outline');
                            toggleBtn.setAttribute('title', 'Hide Password');
                        } else {
                            icon.classList.remove('mdi-eye-off-outline');
                            icon.classList.add('mdi-eye-outline');
                            toggleBtn.setAttribute('title', 'Show Password');
                        }
                    });
                }
            }

            // Setup toggles for common password field IDs
            setupPasswordToggle('togglePassword', 'password', 'togglePasswordIcon');
            setupPasswordToggle('togglePasswordConfirmation', 'password_confirmation', 'togglePasswordConfirmationIcon');
            setupPasswordToggle('toggleNewPassword', 'new_password', 'toggleNewPasswordIcon');
        });
    </script>
    <!-- End Password Toggle -->

    <!-- Global Notification System -->
    <script src="{{ asset('js/notifications.js') }}?v={{ time() }}"></script>
    <!-- End Global Notification System -->

    <!-- Session Expiry Detection via Laravel Reverb (DRY Implementation) -->
    @auth
        <!-- <script>
                            (function() {
                                'use strict';

                                // Session configuration from Laravel
                                const SESSION_CONFIG = {
                                    userId: {{ Auth::id() }},
                                    lifetimeMs: {{ \App\Services\SessionMonitorService::getSessionLifetimeMs() }},
                                    lastActivityTime: Date.now()
                                };

                                /**
                                 * DRY Session Expiry Handler
                                 * Centralized handler for all session expiry scenarios
                                 */
                                const SessionExpiryHandler = {
                                    modalShown: false,

                                    /**
                                     * Initialize session monitoring
                                     */
                                    init() {
                                        console.log('🔒 Session expiry monitoring initialized', {
                                            userId: SESSION_CONFIG.userId,
                                            lifetimeMinutes: SESSION_CONFIG.lifetimeMs / 60000
                                        });

                                        this.listenForWebSocketEvents();
                                        this.setupActivityTracking();
                                        this.setupModalHandler();
                                        this.setupAjaxInterceptor();
                                        this.startSessionTimer();
                                    },

                                    /**
                                     * Listen for session expiry events via WebSocket
                                     */
                                    listenForWebSocketEvents() {
                                        window.Echo.channel(`session-expiry.${SESSION_CONFIG.userId}`)
                                            .listen('.SessionExpired', (data) => {
                                                console.log('📡 Session expired event received via WebSocket:', data);
                                                this.showExpiryModal();
                                            });
                                    },

                                    /**
                                     * Track user activity to reset session timer
                                     */
                                    setupActivityTracking() {
                                        const activityEvents = ['mousedown', 'keydown', 'scroll', 'touchstart'];
                                        const updateActivity = () => {
                                            SESSION_CONFIG.lastActivityTime = Date.now();
                                            console.log('🔄 User activity detected, session timer reset');
                                        };

                                        const throttledUpdate = this.throttle(updateActivity, 5000); // Update every 5 seconds max

                                        activityEvents.forEach(event => {
                                            document.addEventListener(event, throttledUpdate, true);
                                        });
                                    },

                                    /**
                                     * Check if session has expired
                                     */
                                    checkSessionExpiry() {
                                        const now = Date.now();
                                        const timeSinceLastActivity = now - SESSION_CONFIG.lastActivityTime;
                                        const sessionLifetime = SESSION_CONFIG.lifetimeMs;

                                        // If time since last activity exceeds session lifetime
                                        if (timeSinceLastActivity >= sessionLifetime) {
                                            console.log('⏰ Session expired due to inactivity', {
                                                timeSinceLastActivity: Math.floor(timeSinceLastActivity / 1000) + 's',
                                                sessionLifetime: Math.floor(sessionLifetime / 1000) + 's'
                                            });

                                            // Actually logout the user and broadcast to all tabs
                                            this.logoutAndBroadcast();
                                            return true;
                                        }
                                        return false;
                                    },

                                    /**
                                     * Logout user and broadcast to all tabs
                                     * This ensures the session is actually invalidated on the server
                                     */
                                    logoutAndBroadcast() {
                                        if (this.modalShown) {
                                            return; // Already processed
                                        }

                                        this.modalShown = true;
                                        console.log('🚪 Logging out user and broadcasting to all tabs...');

                                        // Make AJAX call to logout endpoint which will:
                                        // 1. Logout the user on the server
                                        // 2. Broadcast to all tabs via WebSocket
                                        // 3. Then we show the modal
                                        fetch('{{ route("session.expired.logout.get") }}', {
                                            method: 'GET',
                                            credentials: 'same-origin',
                                            headers: {
                                                'X-Requested-With': 'XMLHttpRequest',
                                                'Accept': 'application/json'
                                            }
                                        }).then(() => {
                                            console.log('✅ User logged out on server');
                                            // Show modal after logout
                                            this.showExpiryModal();
                                        }).catch((error) => {
                                            console.error('❌ Logout error:', error);
                                            // Show modal anyway
                                            this.showExpiryModal();
                                        });
                                    },

                                    /**
                                     * Start automatic session timer that checks for expiry
                                     * Note: This is VERY lightweight - just comparing two timestamps
                                     */
                                    startSessionTimer() {
                                        // Check session expiry every 30 seconds (lightweight operation)
                                        setInterval(() => {
                                            this.checkSessionExpiry();
                                        }, 30000); // 30 seconds - very low performance impact

                                        // Also check when tab becomes visible (user returns to tab)
                                        // But ONLY if enough time has passed
                                        document.addEventListener('visibilitychange', () => {
                                            if (!document.hidden) {
                                                const timeSinceLastActivity = Date.now() - SESSION_CONFIG.lastActivityTime;
                                                const sessionLifetime = SESSION_CONFIG.lifetimeMs;

                                                // Only check if we're close to or past expiry time
                                                if (timeSinceLastActivity >= sessionLifetime * 0.9) {
                                                    console.log('👁️ Tab became visible, checking session...');
                                                    this.checkSessionExpiry();
                                                } else {
                                                    console.log('👁️ Tab became visible (session still valid)');
                                                }
                                            }
                                        });

                                        console.log('⏰ Session timer started - checks every 30s + when tab visible (if near expiry)');
                                    },

                                    /**
                                     * Setup AJAX interceptor to catch 401 errors
                                     */
                                    setupAjaxInterceptor() {
                                        // Global AJAX error handler
                                        $(document).ajaxError((event, jqXHR, ajaxSettings, thrownError) => {
                                            if (jqXHR.status === 401) {
                                                console.log('🚫 Session expired detected from AJAX request (401)');
                                                this.showExpiryModal();
                                            }
                                        });

                                        // Axios interceptor (if using Axios)
                                        if (window.axios) {
                                            window.axios.interceptors.response.use(
                                                response => response,
                                                error => {
                                                    if (error.response?.status === 401) {
                                                        console.log('🚫 Session expired detected from Axios request (401)');
                                                        this.showExpiryModal();
                                                    }
                                                    return Promise.reject(error);
                                                }
                                            );
                                        }
                                    },

                                    /**
                                     * Setup modal button handlers
                                     */
                                    setupModalHandler() {
                                        $('#sessionExpiredOkButton').on('click', () => {
                                            this.redirectToLogin();
                                        });
                                    },

                                    /**
                                     * Show the session expiry modal (only once)
                                     */
                                    showExpiryModal() {
                                        // Check if this is a manual logout on the current tab
                                        if (sessionStorage.getItem('manual_logout') === 'true') {
                                            console.log('🚪 Manual logout detected - skipping modal, redirecting directly');
                                            sessionStorage.removeItem('manual_logout');
                                            this.redirectToLogin();
                                            return;
                                        }

                                        if (this.modalShown) {
                                            return; // Already shown
                                        }

                                        this.modalShown = true;
                                        console.log('⚠️ Showing session expired modal');

                                        const modal = $('#sessionExpiredModal');
                                        if (modal.length) {
                                            modal.modal({
                                                backdrop: 'static',
                                                keyboard: false
                                            }).modal('show');
                                        } else {
                                            // Fallback: direct redirect if modal not found
                                            console.warn('Modal not found, redirecting immediately');
                                            this.redirectToLogin();
                                        }
                                    },

                                    /**
                                     * Redirect to login page (via logout route to ensure clean logout)
                                     */
                                    redirectToLogin() {
                                        console.log('🔄 Logging out and redirecting to login page');

                                        // Clear storages
                                        sessionStorage.clear();

                                        // Redirect to session expiry logout route
                                        // This ensures the user is properly logged out before redirecting to login
                                        window.location.href = '{{ route("session.expired.logout.get") }}';
                                    },

                                    /**
                                     * Utility: Throttle function to limit execution frequency
                                     */
                                    throttle(func, delay) {
                                        let lastCall = 0;
                                        return function(...args) {
                                            const now = Date.now();
                                            if (now - lastCall >= delay) {
                                                lastCall = now;
                                                return func.apply(this, args);
                                            }
                                        };
                                    }
                                };

                                // Initialize when document is ready
                                $(document).ready(function() {
                                    SessionExpiryHandler.init();
                                });

                                // Expose for debugging (optional)
                                window.SessionExpiryHandler = SessionExpiryHandler;
                            })();
                        </script> -->
    @endauth
    <!-- End Session Expiry Detection -->

    @stack('scripts')

    <!-- iMessage Floating Button (Only for Apple Devices) -->
    @php
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $is_apple_device = preg_match('/(Mac|iPhone|iPad|iPod|Linux)/i', $user_agent);
    @endphp

    @if($is_apple_device)
        <!-- <div class="imessage-float-btn">
                            <a href="sms:+1234567890" title="Contact us via iMessage">
                                <i class="fa fa-apple"></i>
                                <span>iMessage</span>
                            </a>
                        </div> -->
    @endif


    <!-- Notification Bell JavaScript -->
    <script src="{{ asset('assets/js/notification.js') }}?v={{ time() }}"></script>
    <script>
        $(document).ready(function () {
            $('.table-responsive').each(function () {
                const $wrapper = $(this);
                const $table = $wrapper.find('table');

                // Skip if no table inside
                if (!$table.length) return;
                // Check visible rows (works for DataTables)
                const rowCount = $table.find('tbody tr:visible').length;
                if (rowCount <= 2) {
                    $wrapper.addClass('visible-overflow');
                } else {
                    $wrapper.removeClass('visible-overflow');
                }
            });
        });

    </script>
</body>

</html>