<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password changed successfully</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            line-height: 1.6;
            color: #1f1f1f;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        .email-container {
            max-width: 600px;
            margin: 40px auto;
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
        }
        .email-body {
            padding: 40px;
        }
        .email-body p {
            margin: 0 0 20px 0;
            color: #1f1f1f;
            font-size: 14px;
        }
        .greeting {
            font-weight: 600;
            margin-bottom: 20px;
        }
        .login-link {
            display: inline-block;
            color: #1f93ff;
            text-decoration: underline;
            font-size: 14px;
        }
        .email-footer {
            padding: 20px 40px;
            text-align: center;
            color: #888;
            font-size: 12px;
            border-top: 1px solid #e0e0e0;
        }
        .email-footer a {
            color: #1f93ff;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-body">
            <p class="greeting">Hello <a href="mailto:{{ $user->email }}" style="color: #1f93ff; text-decoration: none;">{{ $user->email }}</a>!</p>

            <p>Your password has been changed successfully.</p>

            <p>You can now login to your account using your new password.</p>

            <p>
                <a href="{{ url('/login') }}" class="login-link">Login to AIS CRM Agent</a>
            </p>

            <p>If you did not make this change, please contact your system administrator immediately.</p>
        </div>

        <div class="email-footer">
            <p>Powered by <a href="#">AIS CRM Agent</a></p>
        </div>
    </div>
</body>
</html>

