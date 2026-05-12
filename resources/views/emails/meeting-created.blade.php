<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meeting Scheduled</title>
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
            display: flex;
            align-items: center;
        }
        .meeting-card h2::before {
            content: "📅";
            margin-right: 10px;
            font-size: 28px;
        }
        .detail-row {
            display: flex;
            margin-bottom: 15px;
            padding: 12px;
            background-color: #ffffff;
            border-radius: 6px;
            align-items: flex-start;
        }
        .detail-row:last-child {
            margin-bottom: 0;
        }
        .detail-icon {
            font-size: 20px;
            margin-right: 15px;
            min-width: 25px;
            text-align: center;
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
        .description-box {
            background-color: #f8f9fa;
            border-left: 4px solid #28a745;
            padding: 20px;
            margin: 20px 0;
            border-radius: 6px;
        }
        .description-box h3 {
            margin: 0 0 10px 0;
            color: #28a745;
            font-size: 16px;
        }
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-scheduled {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .status-in-progress {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        .type-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            background-color: #667eea;
            color: white;
        }
        .assignees-section {
            background-color: #fff;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .assignees-section h3 {
            margin: 0 0 15px 0;
            color: #667eea;
            font-size: 16px;
            display: flex;
            align-items: center;
        }
        .assignees-section h3::before {
            content: "👥";
            margin-right: 10px;
        }
        .assignee-item {
            display: flex;
            align-items: center;
            padding: 10px;
            margin-bottom: 8px;
            background-color: #f8f9fa;
            border-radius: 6px;
        }
        .assignee-item:last-child {
            margin-bottom: 0;
        }
        .role-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            margin-right: 12px;
            text-transform: uppercase;
        }
        .role-organizer {
            background-color: #667eea;
            color: white;
        }
        .role-attendee {
            background-color: #6c757d;
            color: white;
        }
        .location-highlight {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-left: 5px solid #ffc107;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }
        .location-highlight::before {
            content: "📍";
            font-size: 30px;
            margin-right: 15px;
        }
        .location-highlight strong {
            color: #856404;
            display: block;
            margin-bottom: 5px;
        }
        .action-buttons {
            text-align: center;
            margin: 30px 0;
        }
        .button {
            display: inline-block;
            padding: 14px 35px;
            margin: 0 10px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(102, 126, 234, 0.3);
        }
        .email-footer {
            background-color: #f8f9fa;
            padding: 25px;
            text-align: center;
            color: #666666;
            font-size: 13px;
            border-top: 2px solid #e9ecef;
        }
        .email-footer p {
            margin: 5px 0;
        }
        .divider {
            height: 2px;
            background: linear-gradient(to right, transparent, #667eea, transparent);
            margin: 25px 0;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <div class="icon">📅</div>
            <h1>Meeting Scheduled</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">AIS CRM System</p>
        </div>
        
        <div class="email-body">
            <div class="greeting">
                Hello {{ $recipientName ?? 'there' }}! 👋
            </div>
            
            <p class="intro-text">
                @if($recipientType === 'client')
                    A new meeting has been scheduled with you. Please find the details below:
                @else
                    You have been assigned to a new meeting. Please find the details below:
                @endif
            </p>

            <div class="meeting-card">
                <h2>{{ $meeting->title }}</h2>
                
                <div class="detail-row">
                    <div class="detail-icon">📅</div>
                    <div class="detail-label">Date:</div>
                    <div class="detail-value">
                        <strong>{{ $meeting->start_time->format('l, F j, Y') }}</strong>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-icon">🕐</div>
                    <div class="detail-label">Start Time:</div>
                    <div class="detail-value">{{ $meeting->start_time->format('g:i A') }}</div>
                </div>

                <div class="detail-row">
                    <div class="detail-icon">🕑</div>
                    <div class="detail-label">End Time:</div>
                    <div class="detail-value">{{ $meeting->end_time->format('g:i A') }}</div>
                </div>

                <div class="detail-row">
                    <div class="detail-icon">⏱️</div>
                    <div class="detail-label">Duration:</div>
                    <div class="detail-value">{{ $meeting->duration }} minutes</div>
                </div>

                <div class="detail-row">
                    <div class="detail-icon">📋</div>
                    <div class="detail-label">Type:</div>
                    <div class="detail-value">
                        <span class="type-badge">{{ ucfirst(str_replace('_', ' ', $meeting->type)) }}</span>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-icon">✅</div>
                    <div class="detail-label">Status:</div>
                    <div class="detail-value">
                        <span class="status-badge status-{{ $meeting->status }}">{{ ucfirst($meeting->status) }}</span>
                    </div>
                </div>

                @if($meeting->client)
                <div class="detail-row">
                    <div class="detail-icon">👤</div>
                    <div class="detail-label">Client:</div>
                    <div class="detail-value">
                        <strong>{{ $meeting->client->full_name }}</strong><br>
                        <small style="color: #666;">{{ $meeting->client->email }}</small>
                    </div>
                </div>
                @endif
            </div>

            @if($meeting->location)
            <div class="location-highlight">
                <div style="flex: 1;">
                    <strong>📍 Location / Meeting Link:</strong>
                    <div style="color: #333; margin-top: 5px; font-size: 15px;">
                        @if(filter_var($meeting->location, FILTER_VALIDATE_URL) || preg_match('/^(https?:\/\/|www\.)/i', $meeting->location))
                            <a href="{{ $meeting->location }}" 
                               style="color: #667eea; text-decoration: none; font-weight: 600; border-bottom: 2px solid #667eea; padding-bottom: 2px;"
                               target="_blank"
                               rel="noopener noreferrer">
                                🔗 {{ $meeting->location }}
                            </a>
                            <br>
                            <small style="color: #999; font-size: 12px; margin-top: 5px; display: inline-block;">
                                Click the link above to join the meeting
                            </small>
                        @else
                            {{ $meeting->location }}
                        @endif
                    </div>
                </div>
            </div>
            @endif

            @if($meeting->description)
            <div class="description-box">
                <h3>📝 Description:</h3>
                <p style="margin: 0; color: #555; line-height: 1.8;">
                    {!! nl2br(e($meeting->description)) !!}
                </p>
            </div>
            @endif

            @if($meeting->agenda)
            <div class="description-box">
                <h3>📋 Agenda:</h3>
                <p style="margin: 0; color: #555; line-height: 1.8;">
                    {!! nl2br(e($meeting->agenda)) !!}
                </p>
            </div>
            @endif

            @if($meeting->users && $meeting->users->count() > 0)
            <div class="assignees-section">
                <h3>Meeting Participants</h3>
                @foreach($meeting->users as $assignee)
                <div class="assignee-item">
                    <span class="role-badge role-{{ $assignee->pivot->role }}">
                        {{ ucfirst($assignee->pivot->role) }}
                    </span>
                    <div>
                        <strong>{{ $assignee->name }}</strong><br>
                        <small style="color: #666;">{{ $assignee->email }}</small>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            <div class="divider"></div>

            <p style="text-align: center; color: #666; font-size: 14px; margin: 25px 0;">
                @if($recipientType === 'client')
                    Please make sure you're available at the scheduled time. If you need to reschedule, 
                    please contact us as soon as possible.
                @else
                    Please review the meeting details and prepare accordingly. 
                    Make sure to add this to your calendar.
                @endif
            </p>

            <div style="background-color: #f8f9fa; border-radius: 8px; padding: 20px; margin: 25px 0; text-align: center;">
                <p style="margin: 0 0 10px 0; color: #667eea; font-weight: 600;">
                    📧 Need to make changes?
                </p>
                <p style="margin: 0; color: #666; font-size: 13px;">
                    Please contact the meeting organizer or reach out to our support team.
                </p>
            </div>
        </div>
        
        <div class="email-footer">
            <p><strong>AIS CRM System</strong></p>
            <p>This is an automated notification. Please do not reply to this email.</p>
            <p style="margin-top: 15px; color: #999; font-size: 12px;">
                © {{ date('Y') }} AIS Technologies. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>

