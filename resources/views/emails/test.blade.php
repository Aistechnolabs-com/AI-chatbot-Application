<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Email</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .email-container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        .email-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            padding: 30px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }
        .email-body {
            padding: 40px 30px;
            color: #333333;
            line-height: 1.6;
        }
        .email-body h2 {
            color: #667eea;
            font-size: 22px;
            margin-top: 0;
        }
        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 15px 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .info-box strong {
            color: #667eea;
            display: block;
            margin-bottom: 5px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            margin: 20px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 600;
        }
        .email-footer {
            background-color: #f8f9fa;
            padding: 20px 30px;
            text-align: center;
            color: #666666;
            font-size: 14px;
            border-top: 1px solid #e0e0e0;
        }
        .success-badge {
            display: inline-block;
            background-color: #28a745;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <h1>✉️ AIS CRM System</h1>
            <div class="success-badge">✓ Email Test Successful</div>
        </div>
        
        <div class="email-body">
            <h2>Hello from AIS CRM!</h2>
            
            <p>This is a test email to verify that your email configuration is working correctly.</p>
            
            <div class="info-box">
                <strong>Email Configuration Details:</strong>
                <p style="margin: 5px 0;">
                    <strong>SMTP Host:</strong> smtp.mailgun.org<br>
                    <strong>SMTP Port:</strong> 587<br>
                    <strong>Encryption:</strong> TLS<br>
                    <strong>From:</strong> misteam@aistechnolabs.com
                </p>
            </div>

            @if(isset($data['message']))
            <div class="info-box">
                <strong>Test Message:</strong>
                <p style="margin: 5px 0;">{{ $data['message'] }}</p>
            </div>
            @endif

            @if(isset($data['sent_at']))
            <div class="info-box">
                <strong>Sent At:</strong>
                <p style="margin: 5px 0;">{{ $data['sent_at'] }}</p>
            </div>
            @endif
            
            <p>If you received this email, it means:</p>
            <ul>
                <li>✅ SMTP configuration is correct</li>
                <li>✅ Email sending is working properly</li>
                <li>✅ Laravel Mail system is configured</li>
                <li>✅ Mailgun integration is successful</li>
            </ul>

            <p>You can now use this email functionality throughout your CRM system for:</p>
            <ul>
                <li>Sending notifications to users</li>
                <li>Client communications</li>
                <li>Meeting reminders</li>
                <li>Follow-up emails</li>
                <li>System alerts and reports</li>
            </ul>
        </div>
        
        <div class="email-footer">
            <p><strong>AIS CRM Agent System</strong></p>
            <p>This is an automated test email. Please do not reply.</p>
            <p style="font-size: 12px; color: #999; margin-top: 10px;">
                © {{ date('Y') }} AIS Technologies. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>

