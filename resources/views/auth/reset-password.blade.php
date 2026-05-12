<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AIS CRM Agent</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/css/vendor.bundle.base.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/mdi/css/materialdesignicons.min.css') }}">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Ubuntu', sans-serif;
        }
        .reset-password-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            width: 100%;
            max-width: 500px;
        }
        .reset-password-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .reset-password-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }
        .reset-password-header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }
        .reset-password-body {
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
        .btn-submit {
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
        .btn-submit:hover {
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
        .text-center {
            text-align: center;
        }
        .mt-3 {
            margin-top: 20px;
        }
        .back-to-login {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .back-to-login:hover {
            color: #764ba2;
            text-decoration: underline;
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
        .requirements-box {
            background-color: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            font-size: 13px;
        }
        .requirements-box strong {
            display: block;
            margin-bottom: 8px;
            color: #333;
        }
        .requirements-box ul {
            margin: 0;
            padding-left: 20px;
            color: #555;
        }
        .requirements-box li {
            margin: 5px 0;
        }
        .strength-meter {
            margin-top: 8px;
            height: 4px;
            background-color: #e1e5e9;
            border-radius: 2px;
            overflow: hidden;
        }
        .strength-meter-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease, background-color 0.3s ease;
        }
        .strength-text {
            font-size: 12px;
            margin-top: 4px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="reset-password-container">
        <div class="reset-password-header">
            <h2><i class="mdi mdi-lock-reset"></i> Reset Password</h2>
            <p>Create a new secure password for your account</p>
        </div>

        <div class="reset-password-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin: 0; padding-left: 20px;">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="requirements-box">
                <strong><i class="mdi mdi-information"></i> Password Requirements:</strong>
                <ul>
                    <li>Minimum 8 characters</li>
                    <li>At least one uppercase letter (A-Z)</li>
                    <li>At least one lowercase letter (a-z)</li>
                    <li>At least one number (0-9)</li>
                    <li>At least one special character (@$!%*?&#)</li>
                </ul>
            </div>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf

                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <div class="mb-3">
                    <label for="email-display" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        <i class="mdi mdi-email"></i> Email Address
                    </label>
                    <input type="email"
                           id="email-display"
                           class="form-control"
                           value="{{ $email }}"
                           disabled
                           style="background-color: #f8f9fa; cursor: not-allowed;">
                </div>

                <div class="mb-3">
                    <label for="password" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        <i class="mdi mdi-lock"></i> New Password
                    </label>
                    <div class="password-wrapper">
                        <input type="password"
                               id="password"
                               name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Enter your new password"
                               required>
                        <button type="button" class="password-toggle" id="togglePassword" title="Show/Hide Password">
                            <i class="mdi mdi-eye-outline" id="toggleIcon"></i>
                        </button>
                    </div>
                    <div class="strength-meter">
                        <div class="strength-meter-fill" id="strengthMeterFill"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                </div>

                <div class="mb-3">
                    <label for="password_confirmation" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        <i class="mdi mdi-lock-check"></i> Confirm Password
                    </label>
                    <div class="password-wrapper">
                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               class="form-control @error('password_confirmation') is-invalid @enderror"
                               placeholder="Confirm your new password"
                               required>
                        <button type="button" class="password-toggle" id="togglePasswordConfirm" title="Show/Hide Password">
                            <i class="mdi mdi-eye-outline" id="toggleIconConfirm"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="mdi mdi-check-circle"></i> Reset Password
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="{{ route('login') }}" class="back-to-login">
                    <i class="mdi mdi-arrow-left"></i> Back to Login
                </a>
            </div>
        </div>
    </div>

    <script src="{{ asset('assets/vendors/js/vendor.bundle.base.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password toggle functionality
            function setupPasswordToggle(toggleBtnId, passwordInputId, toggleIconId) {
                const toggleBtn = document.getElementById(toggleBtnId);
                const passwordInput = document.getElementById(passwordInputId);
                const toggleIcon = document.getElementById(toggleIconId);

                if (toggleBtn && passwordInput && toggleIcon) {
                    toggleBtn.addEventListener('click', function() {
                        const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                        passwordInput.setAttribute('type', type);

                        if (type === 'text') {
                            toggleIcon.classList.remove('mdi-eye-outline');
                            toggleIcon.classList.add('mdi-eye-off-outline');
                            toggleBtn.setAttribute('title', 'Hide Password');
                        } else {
                            toggleIcon.classList.remove('mdi-eye-off-outline');
                            toggleIcon.classList.add('mdi-eye-outline');
                            toggleBtn.setAttribute('title', 'Show Password');
                        }
                    });
                }
            }

            setupPasswordToggle('togglePassword', 'password', 'toggleIcon');
            setupPasswordToggle('togglePasswordConfirm', 'password_confirmation', 'toggleIconConfirm');

            // Password strength meter
            const passwordInput = document.getElementById('password');
            const strengthMeterFill = document.getElementById('strengthMeterFill');
            const strengthText = document.getElementById('strengthText');

            if (passwordInput && strengthMeterFill && strengthText) {
                passwordInput.addEventListener('input', function() {
                    const password = this.value;
                    let strength = 0;

                    if (password.length >= 8) strength++;
                    if (/[a-z]/.test(password)) strength++;
                    if (/[A-Z]/.test(password)) strength++;
                    if (/[0-9]/.test(password)) strength++;
                    if (/[@$!%*?&#]/.test(password)) strength++;

                    const percentage = (strength / 5) * 100;
                    strengthMeterFill.style.width = percentage + '%';

                    if (strength === 0) {
                        strengthMeterFill.style.backgroundColor = '#e1e5e9';
                        strengthText.textContent = '';
                        strengthText.style.color = '#666';
                    } else if (strength <= 2) {
                        strengthMeterFill.style.backgroundColor = '#dc3545';
                        strengthText.textContent = 'Weak Password';
                        strengthText.style.color = '#dc3545';
                    } else if (strength <= 3) {
                        strengthMeterFill.style.backgroundColor = '#ffc107';
                        strengthText.textContent = 'Fair Password';
                        strengthText.style.color = '#ffc107';
                    } else if (strength <= 4) {
                        strengthMeterFill.style.backgroundColor = '#17a2b8';
                        strengthText.textContent = 'Good Password';
                        strengthText.style.color = '#17a2b8';
                    } else {
                        strengthMeterFill.style.backgroundColor = '#28a745';
                        strengthText.textContent = 'Strong Password';
                        strengthText.style.color = '#28a745';
                    }
                });
            }

            // Password match validation
            const passwordConfirmInput = document.getElementById('password_confirmation');
            if (passwordInput && passwordConfirmInput) {
                passwordConfirmInput.addEventListener('input', function() {
                    if (this.value && passwordInput.value !== this.value) {
                        this.style.borderColor = '#dc3545';
                    } else {
                        this.style.borderColor = '#28a745';
                    }
                });
            }
        });
    </script>
</body>
</html>

