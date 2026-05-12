<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>URGENT ESCALATION - MOM Overdue</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f7f9;
            margin: 0;
            padding: 0;
            line-height: 1.6;
        }

        .email-container {
            max-width: 650px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            border: 3px solid #dc3545;
        }

        .email-header {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: #ffffff;
            padding: 35px 30px;
            text-align: center;
        }

        .email-header h1 {
            margin: 0;
            font-size: 28px;
            font-weight: 600;
        }

        .email-header .icon {
            font-size: 50px;
            margin-bottom: 15px;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.1);
            }
        }

        .email-body {
            padding: 40px 35px;
            color: #333333;
        }

        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
            color: #dc3545;
            font-weight: 600;
        }

        .urgent-banner {
            background-color: #f8d7da;
            border: 3px solid #dc3545;
            padding: 25px;
            margin: 25px 0;
            border-radius: 8px;
            text-align: center;
        }

        .urgent-banner h3 {
            margin: 0 0 10px 0;
            color: #721c24;
            font-size: 24px;
            text-transform: uppercase;
        }

        .urgent-banner p {
            margin: 0;
            color: #721c24;
            font-size: 18px;
            font-weight: 600;
        }

        .intro-text {
            margin-bottom: 30px;
            color: #555;
            font-size: 15px;
            background-color: #fff3cd;
            padding: 15px;
            border-left: 4px solid #ffc107;
            border-radius: 6px;
        }

        .meeting-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left: 5px solid #dc3545;
            padding: 25px;
            margin: 25px 0;
            border-radius: 8px;
        }

        .meeting-card h2 {
            margin: 0 0 20px 0;
            color: #dc3545;
            font-size: 24px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 15px;
            padding: 12px;
            background-color: #ffffff;
            border-radius: 6px;
        }

        .detail-label {
            font-weight: 600;
            color: #dc3545;
            margin-right: 10px;
            min-width: 150px;
        }

        .detail-value {
            color: #333;
            flex: 1;
        }

        .assignees-section {
            background-color: #f8d7da;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border: 2px solid #dc3545;
        }

        .assignees-section h3 {
            margin: 0 0 15px 0;
            color: #721c24;
            font-size: 18px;
        }

        .assignee-item {
            padding: 10px;
            background-color: #ffffff;
            border-radius: 6px;
            margin-bottom: 10px;
            border-left: 3px solid #dc3545;
        }

        .action-button {
            display: inline-block;
            padding: 15px 35px;
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin: 20px 0;
            text-align: center;
            transition: transform 0.2s;
            font-size: 16px;
        }

        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        }

        .consequences-box {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            margin: 25px 0;
            border-radius: 8px;
        }

        .consequences-box h4 {
            margin: 0 0 10px 0;
            color: #856404;
        }

        .consequences-box ul {
            margin: 10px 0;
            padding-left: 20px;
            color: #856404;
        }

        .divider {
            height: 1px;
            background: linear-gradient(to right, transparent, #ddd, transparent);
            margin: 30px 0;
        }

        .email-footer {
            background-color: #f8f9fa;
            padding: 25px;
            text-align: center;
            color: #666;
            font-size: 13px;
        }

        .email-footer p {
            margin: 5px 0;
        }
    </style>
</head>

<body>
    <div class="email-container">
        <div class="email-header">
            <div class="icon">🚨</div>
            <h1>URGENT ESCALATION</h1>
        </div>

        <div class="email-body">
            <div class="urgent-banner">
                <h3>⏰ 3+ Hours Overdue</h3>
                <p>IMMEDIATE ACTION REQUIRED</p>
            </div>

            <p class="greeting">URGENT NOTICE</p>

            <div class="intro-text">
                <strong>⚠️ CRITICAL:</strong> This is an escalation notice. The Minutes of Meeting (MOM)
                for the following meeting has not been submitted despite multiple reminders.
                This matter requires immediate attention and resolution.
            </div>

            <div class="meeting-card">
                <h2>{{ $meeting->title }}</h2>

                <div class="detail-row">
                    <div class="detail-label">Meeting Type:</div>
                    <div class="detail-value">{{ ucfirst(str_replace('_', ' ', $meeting->type)) }}</div>
                </div>

                @if($meeting->client)
                <div class="detail-row">
                    <div class="detail-label">Client:</div>
                    <div class="detail-value">
                        <strong>{{ $meeting->client->full_name }}</strong><br>
                        <small style="color: #666;">{{ $meeting->client->email }}</small>
                    </div>
                </div>
                @endif

                <div class="detail-row">
                    <div class="detail-label">Meeting End Time:</div>
                    <div class="detail-value">
                        {{ $meeting->end_time->format('M d, Y g:i A') }}
                        <br>
                        <small style="color: #dc3545; font-weight: 600;">
                            <strong>ENDED: {{ $meeting->end_time->diffForHumans() }}</strong>
                        </small>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Status:</div>
                    <div class="detail-value">
                        <span
                            style="background-color: #dc3545; color: white; padding: 5px 15px; border-radius: 20px; font-size: 13px; font-weight: 600;">
                            ⚠️ CRITICALLY OVERDUE
                        </span>
                    </div>
                </div>

                @if($meeting->location)
                <div class="detail-row">
                    <div class="detail-label">Location:</div>
                    <div class="detail-value">{{ $meeting->location }}</div>
                </div>
                @endif
            </div>

            @if($meeting->users && $meeting->users->count() > 0)
            <div class="assignees-section">
                <h3>🎯 Responsible Agents:</h3>
                @foreach($meeting->users as $assignee)
                <div class="assignee-item">
                    <strong>{{ $assignee->name }}</strong><br>
                    <small style="color: #666;">{{ $assignee->email }}</small>
                </div>
                @endforeach
            </div>
            @endif

            <div class="consequences-box">
                <h4>📋 Escalation Timeline:</h4>
                <ul>
                    <li><strong>0 hours:</strong> Initial reminder sent to agents ✓</li>
                    <li><strong>2 hours:</strong> Notification sent to admin and top management ✓</li>
                    <li><strong>3 hours:</strong> ESCALATION - This email ⚠️</li>
                </ul>
            </div>

            <div
                style="background-color: #f8d7da; border-radius: 8px; padding: 20px; margin: 25px 0; border: 2px solid #dc3545;">
                <p style="margin: 0; color: #721c24; font-size: 15px; font-weight: 600;">
                    <strong>🚨 IMMEDIATE ACTION REQUIRED:</strong><br><br>
                    The Minutes of Meeting MUST be submitted immediately. Failure to document meeting
                    outcomes affects:
                </p>
                <ul style="color: #721c24; margin: 10px 0;">
                    <li>Client relationship and accountability</li>
                    <li>Action item tracking and follow-up</li>
                    <li>Legal and compliance requirements</li>
                    <li>Team performance metrics</li>
                </ul>
            </div>

            <div style="text-align: center;">
                <a href="{{ route('crm.meetings.edit', $meeting->id) }}" class="action-button">
                    🚨 SUBMIT MOM IMMEDIATELY
                </a>
            </div>

            <div class="divider"></div>

            <p style="text-align: center; color: #666; font-size: 14px; margin: 25px 0;">
                <strong>This is a system-generated escalation.</strong><br>
                Further delays may result in additional administrative action.
            </p>

            @if($meeting->agenda)
            <div style="background-color: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                <h4 style="margin: 0 0 10px 0; color: #dc3545;">📋 Meeting Agenda (For Reference):</h4>
                <p style="margin: 0; color: #555; line-height: 1.8; white-space: pre-line;">{{ $meeting->agenda }}</p>
            </div>
            @endif
        </div>

        <div class="email-footer">
            <p><strong>AIS CRM System - Critical Escalation</strong></p>
            <p style="color: #dc3545; font-weight: 600;">This is an automated escalation notice requiring immediate
                action.</p>
            <p style="margin-top: 15px; color: #999; font-size: 12px;">
                © {{ date('Y') }} AIS Technologies. All rights reserved.
            </p>
        </div>
    </div>
</body>

</html>