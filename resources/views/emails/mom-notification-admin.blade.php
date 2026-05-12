<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MOM Alert - Admin Notification</title>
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
            background: linear-gradient(135deg, #ff9800 0%, #ff5722 100%);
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
            color: #ff9800;
            font-weight: 600;
        }
        .intro-text {
            margin-bottom: 30px;
            color: #555;
            font-size: 15px;
        }
        .alert-banner {
            background-color: #fff3cd;
            border: 2px solid #ffc107;
            padding: 20px;
            margin: 25px 0;
            border-radius: 8px;
            text-align: center;
        }
        .alert-banner h3 {
            margin: 0 0 10px 0;
            color: #856404;
            font-size: 20px;
        }
        .alert-banner p {
            margin: 0;
            color: #856404;
            font-size: 16px;
        }
        .meeting-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-left: 5px solid #ff9800;
            padding: 25px;
            margin: 25px 0;
            border-radius: 8px;
        }
        .meeting-card h2 {
            margin: 0 0 20px 0;
            color: #ff9800;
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
            color: #ff9800;
            margin-right: 10px;
            min-width: 150px;
        }
        .detail-value {
            color: #333;
            flex: 1;
        }
        .assignees-section {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .assignees-section h3 {
            margin: 0 0 15px 0;
            color: #ff9800;
            font-size: 18px;
        }
        .assignee-item {
            padding: 10px;
            background-color: #ffffff;
            border-radius: 6px;
            margin-bottom: 10px;
            border-left: 3px solid #ff9800;
        }
        .action-button {
            display: inline-block;
            padding: 15px 35px;
            background: linear-gradient(135deg, #ff9800 0%, #ff5722 100%);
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
            box-shadow: 0 4px 12px rgba(255, 152, 0, 0.4);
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
            <div class="icon">⚠️</div>
            <h1>MOM Alert - Admin Notification</h1>
        </div>
        
        <div class="email-body">
            <p class="greeting">Dear Admin / Management,</p>
            
            <div class="alert-banner">
                <h3>⏰ 2 Hours Overdue</h3>
                <p>Minutes of Meeting has not been submitted for the following meeting</p>
            </div>

            <p class="intro-text">
                This is an administrative notification that a meeting has ended over 2 hours ago, 
                but the Minutes of Meeting (MOM) has not yet been submitted by the assigned agents.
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
                    <div class="detail-label">Meeting End Time:</div>
                    <div class="detail-value">
                        {{ $meeting->end_time->format('M d, Y g:i A') }}
                        <br>
                        <small style="color: #dc3545;">
                            <strong>{{ $meeting->end_time->diffForHumans() }}</strong>
                        </small>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-label">Status:</div>
                    <div class="detail-value">
                        <span style="background-color: #dc3545; color: white; padding: 5px 15px; border-radius: 20px; font-size: 13px;">
                            MOM Pending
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
                <h3>👥 Assigned Agents (Responsible for MOM):</h3>
                @foreach($meeting->users as $assignee)
                <div class="assignee-item">
                    <strong>{{ $assignee->name }}</strong><br>
                    <small style="color: #666;">{{ $assignee->email }}</small>
                </div>
                @endforeach
            </div>
            @endif

            <div style="background-color: #fff3cd; border-radius: 8px; padding: 20px; margin: 25px 0; border-left: 4px solid #ffc107;">
                <p style="margin: 0; color: #856404; font-size: 14px;">
                    <strong>📌 Action Required:</strong> Please follow up with the assigned agents to ensure 
                    the Minutes of Meeting is submitted promptly. Proper documentation is essential for 
                    maintaining accountability and tracking action items.
                </p>
            </div>

            <div style="text-align: center;">
                <a href="{{ route('crm.meetings.show', $meeting->id) }}" class="action-button">
                    👁️ View Meeting Details
                </a>
            </div>

            <div class="divider"></div>

            <p style="text-align: center; color: #666; font-size: 14px; margin: 25px 0;">
                <strong>Timeline:</strong><br>
                • Initial reminder sent to agents at meeting end time<br>
                • This notification sent at 2 hours after meeting end<br>
                • Escalation will be sent at 3 hours if MOM is still not submitted
            </p>
        </div>
        
        <div class="email-footer">
            <p><strong>AIS CRM System - Administrative Alert</strong></p>
            <p>This is an automated notification for management oversight.</p>
            <p style="margin-top: 15px; color: #999; font-size: 12px;">
                © {{ date('Y') }} AIS Technologies. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>

