<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOM Reminder</title>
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
        }

        .email-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
        }

        .email-body {
            padding: 40px 35px;
            color: #333333;
        }

        .greeting {
            font-size: 18px;
            margin-bottom: 20px;
            color: #667eea;
            font-weight: 600;
        }

        .intro-text {
            margin-bottom: 30px;
            color: #555;
            font-size: 15px;
        }

        .meeting-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left: 5px solid #667eea;
            padding: 25px;
            margin: 25px 0;
            border-radius: 8px;
        }

        .meeting-card h2 {
            margin: 0 0 20px 0;
            color: #667eea;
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
            color: #667eea;
            margin-right: 10px;
            min-width: 120px;
        }

        .detail-value {
            color: #333;
            flex: 1;
        }

        .alert-box {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            margin: 25px 0;
            border-radius: 8px;
        }

        .alert-box strong {
            color: #856404;
            font-size: 16px;
        }

        .alert-box p {
            margin: 10px 0 0 0;
            color: #856404;
        }

        .action-button {
            display: inline-block;
            padding: 15px 35px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            margin: 20px 0;
            text-align: center;
            transition: transform 0.2s;
        }

        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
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
            <div class="icon">📝</div>
            <h1>Minutes of Meeting Reminder</h1>
        </div>

        <div class="email-body">
            <p class="greeting">Hello {{ $agent->name }},</p>

            <p class="intro-text">
                This is a friendly reminder that the following meeting has ended and is awaiting Minutes of Meeting
                (MOM) submission.
            </p>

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
                    <div class="detail-label">Start Time:</div>
                    <div class="detail-value">{{ $meeting->start_time->format('M d, Y g:i A') }}</div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">End Time:</div>
                    <div class="detail-value">{{ $meeting->end_time->format('M d, Y g:i A') }}</div>
                </div>

                @if($meeting->location)
                <div class="detail-row">
                    <div class="detail-label">Location:</div>
                    <div class="detail-value">{{ $meeting->location }}</div>
                </div>
                @endif
            </div>

            <div class="alert-box">
                <strong>⏰ Action Required</strong>
                <p>Please submit the Minutes of Meeting as soon as possible to document the key discussion points,
                    decisions made, and action items from this meeting.</p>
            </div>

            <div style="text-align: center;">
                <a href="{{ route('crm.meetings.edit', $meeting->id) }}" class="action-button">
                    📝 Add Minutes of Meeting
                </a>
            </div>

            <div class="divider"></div>

            <p style="text-align: center; color: #666; font-size: 14px; margin: 25px 0;">
                <strong>Why is this important?</strong><br>
                Minutes of Meeting help maintain accountability, track decisions, and ensure
                all participants are aligned on next steps. Timely documentation ensures accuracy
                and helps with future reference.
            </p>

            @if($meeting->agenda)
            <div style="background-color: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                <h4 style="margin: 0 0 10px 0; color: #667eea;">📋 Meeting Agenda (For Reference):</h4>
                <p style="margin: 0; color: #555; line-height: 1.8; white-space: pre-line;">{{ $meeting->agenda }}</p>
            </div>
            @endif

            <div
                style="background-color: #e7f3ff; border-radius: 8px; padding: 20px; margin: 25px 0; border-left: 4px solid #2196F3;">
                <p style="margin: 0; color: #0c5460; font-size: 14px;">
                    <strong>💡 Tip:</strong> Include key points, decisions, action items, and responsible persons.
                    Be concise but comprehensive.
                </p>
            </div>
        </div>

        <div class="email-footer">
            <p><strong>AIS CCP System</strong></p>
            <p>This is an automated reminder. Please submit your MOM at your earliest convenience.</p>
            <p style="margin-top: 15px; color: #999; font-size: 12px;">
                © {{ date('Y') }} AIS Technologies. All rights reserved.
            </p>
        </div>
    </div>
</body>

</html>