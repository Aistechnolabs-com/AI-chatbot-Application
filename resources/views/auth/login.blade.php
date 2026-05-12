<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AIS CCP Agent</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">

    <!-- PWA Meta Tags -->
    @laravelPWA
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Ubuntu', sans-serif;
        }

        .login-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 400px;
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }

        .login-body {
            padding: 40px 30px;
        }

        .mb-3 {
            margin-bottom: 20px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .btn-login:hover {
            transform: translateY(-2px);
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-danger {
            background-color: #fee;
            color: #c53030;
            border: 1px solid #fed7d7;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .text-center {
            text-align: center;
        }

        .mt-3 {
            margin-top: 15px;
        }

        .text-muted {
            color: #6c757d;
        }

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
        }

        .password-toggle:hover {
            color: #764ba2;
        }

        .password-wrapper .form-control {
            padding-right: 45px;
        }

        .password-wrapper .form-control.is-invalid {
            padding-right: 75px;
        }

        .password-wrapper .form-control.is-invalid~.password-toggle {
            right: 45px;
        }

        .btn-login:disabled {
            opacity: 0.8;
            cursor: not-allowed;
            filter: grayscale(0.2);
        }

        .spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.8s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Notification Notice Styles */
        .notice-container {
            margin-top: 30px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 12px;
            border-left: 5px solid #667eea;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .notice-title {
            display: flex;
            align-items: center;
            font-weight: 700;
            color: #4a5568;
            margin-bottom: 12px;
            font-size: 16px;
        }

        .notice-title i {
            margin-right: 10px;
            color: #667eea;
            font-size: 20px;
        }

        .device-notice {
            margin-bottom: 15px;
            padding: 12px;
            border-radius: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .device-notice h4 {
            margin: 0 0 8px 0;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .device-notice h4 i {
            margin-right: 8px;
        }

        .android-header { color: #3DDC84; }
        .ios-header { color: #000000; }
        .both-header { color: #667eea; }

        .notice-text {
            font-size: 13px;
            line-height: 1.5;
            color: #4a5568;
            margin: 0;
        }

        .notice-text strong {
            color: #2d3748;
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 20px;
        }

        .modal-content {
            background: white;
            border-radius: 20px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            animation: modalFadeIn 0.4s ease-out;
            overflow: hidden;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            text-align: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-header h3 i {
            margin-right: 10px;
        }

        .modal-body {
            padding: 25px;
        }

        .modal-footer {
            padding: 15px 25px 25px;
            text-align: center;
        }

        .btn-modal-ok {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 40px;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-modal-ok:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }

        .notice-container {
            margin-top: 0;
            padding: 0;
            background: none;
            border-radius: 0;
            border-left: none;
            box-shadow: none;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <h2><i class="mdi mdi-account-circle"></i> AIS CCP Agent</h2>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">Sign in to your account</p>
        </div>

        <div class="login-body">
            @if ($errors->any())
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            @if (session('success'))
            <div class="alert alert-success">
                <i class="mdi mdi-check-circle"></i> {{ session('success') }}
            </div>
            @endif

            <form id="loginForm" method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-3">
                    <label for="username" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        <i class="mdi mdi-account"></i> Username or Email
                    </label>
                    <input type="text" id="username" name="username"
                        class="form-control @error('username') is-invalid @enderror" value="{{ old('username') }}"
                        placeholder="Enter your username or email" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        <i class="mdi mdi-lock"></i> Password
                    </label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Enter your password" required>
                        <button type="button" class="password-toggle" id="togglePassword" title="Show/Hide Password">
                            <i class="mdi mdi-eye-outline" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3"
                    style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px;">
                    <div style="display: flex; align-items: center;">
                        <input type="checkbox" id="remember" name="remember" style="margin-right: 8px;">
                        <label for="remember" style="margin: 0; font-size: 14px; color: #666;">
                            Remember me
                        </label>
                    </div>
                    <a href="{{ route('password.request') }}"
                        style="font-size: 14px; color: #667eea; text-decoration: none; font-weight: 500;">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit" class="btn-login" id="loginBtn">
                    <span id="btnText"><i class="mdi mdi-login"></i> Sign In</span>
                </button>
            </form>

            {{-- Notice container removed from here and moved to modal --}}
        </div>
    </div>

    <!-- Notification Modal -->
    <div id="notificationModal" class="modal-overlay">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="mdi mdi-bell-ring"></i> Important Notice</h3>
            </div>
            <div class="modal-body">
                <div class="notice-container">
                    <div class="device-notice">
                        <h4 class="android-header"><i class="mdi mdi-android"></i> For Android Users</h4>
                        <p class="notice-text">
                            To enable push notifications, please <strong>click on any conversation</strong> after opening
                            the app. You'll be prompted to allow notifications. Please click <strong>"Allow"</strong> to
                            start receiving updates!
                        </p>
                    </div>

                    <div class="device-notice">
                        <h4 class="ios-header"><i class="mdi mdi-apple"></i> For iOS Users</h4>
                        <p class="notice-text">
                            Due to iOS limitations, the notification permission request will not appear automatically.
                            It will only appear after you click the <strong>"View Conversation"</strong> button in the
                            notification bell.
                        </p>
                    </div>

                    <div class="device-notice" style="margin-bottom: 0;">
                        <h4 class="both-header"><i class="mdi mdi-cellphone-link"></i> Both Devices</h4>
                        <p class="notice-text">
                            Once you install the app, the permission pop-up will appear <strong>only once</strong>. If
                            you want to change your preferences later, you will need to <strong>reinstall the
                                app</strong>.
                        </p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-modal-ok" id="closeModal">Got it, Proceed</button>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/vendors/js/vendor.bundle.base.js') }}"></script>
    <script>
        // Password toggle functionality
        document.addEventListener('DOMContentLoaded', function () {
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');

            if (togglePassword && passwordInput && toggleIcon) {
                togglePassword.addEventListener('click', function () {
                    // Toggle the password field type
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);

                    // Toggle the icon
                    if (type === 'text') {
                        toggleIcon.classList.remove('mdi-eye-outline');
                        toggleIcon.classList.add('mdi-eye-off-outline');
                        togglePassword.setAttribute('title', 'Hide Password');
                    } else {
                        toggleIcon.classList.remove('mdi-eye-off-outline');
                        toggleIcon.classList.add('mdi-eye-outline');
                        togglePassword.setAttribute('title', 'Show Password');
                    }
                });
            }

            // Form submission handling
            const loginForm = document.getElementById("loginForm");
            const btn = document.getElementById("loginBtn");
            const btnText = document.getElementById("btnText");

            if (loginForm && btn && btnText) {
                loginForm.addEventListener("submit", function () {
                    // Disable button and show loading state
                    btn.disabled = true;
                    btnText.innerHTML = '<span class="spinner"></span> Signing in...';
                });
            }

            // If Laravel returns back with errors, re-enable button
            const hasErrors = {{ $errors->any() ? 'true' : 'false' }};
            if (hasErrors && btn && btnText) {
                btn.disabled = false;
                btnText.innerHTML = '<i class="mdi mdi-login"></i> Sign In';
            }

            // Modal Functionality
            const modal = document.getElementById('notificationModal');
            const closeModalBtn = document.getElementById('closeModal');

            if (modal && closeModalBtn) {
                // Show modal automatically on load
                modal.style.display = 'flex';

                // Close modal on button click
                closeModalBtn.addEventListener('click', function () {
                    modal.style.opacity = '0';
                    modal.style.transition = 'opacity 0.3s ease';
                    setTimeout(() => {
                        modal.style.display = 'none';
                    }, 300);
                });

                // Also close if clicking outside the modal content
                modal.addEventListener('click', function (e) {
                    if (e.target === modal) {
                        closeModalBtn.click();
                    }
                });
            }
        });
    </script>
</body>

</html>