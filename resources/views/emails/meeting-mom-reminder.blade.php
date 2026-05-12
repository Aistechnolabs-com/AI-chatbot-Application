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
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
            color: #ffffff;
            padding: 35px 30px;
            text-align: center;
        }
        .email-header h1 {
            margin: 0;
            font-size: 26px;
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
            color: #ff6b6b;
            font-weight: 600;
        }
        .alert-box {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-left: 5px solid #ff6b6b;
            padding: 25px;
            margin: 25px 0;
            border-radius: 8px;
            display: flex;
            align-items: flex-start;
        }
        .alert-box::before {
            content: "⚠️";
            font-size: 40px;
            margin-right: 20px;
            flex-shrink: 0;
        }
        .alert-content {
            flex: 1;
        }
        .alert-content h3 {
            margin: 0 0 10px 0;
            color: #ff6b6b;
            font-size: 18px;
        }
        .alert-content p {
            margin: 0;
            color: #856404;
            font-size: 15px;
        }
        .meeting-card {
            background: #f8f9fa;
            border-left: 5px solid #667eea;
            padding: 25px;
            margin: 25px 0;
            border-radius: 8px;
        }
        .meeting-card h2 {
            margin: 0 0 20px 0;
            color: #667eea;
            font-size: 22px;
            display: flex;
            align-items: center;
        }
        .meeting-card h2::before {
            content: "📅";
            margin-right: 10px;
            font-size: 26px;
        }
        .detail-row {
            display: flex;
            margin-bottom: 12px;
            padding: 10px;
            background-color: #ffffff;
            border-radius: 6px;
            align-items: flex-start;
        }
        .detail-row:last-child {
            margin-bottom: 0;
        }
        .detail-icon {
            font-size: 18px;
            margin-right: 12px;
            min-width: 22px;
            text-align: center;
        }
        .detail-label {
            font-weight: 600;
            color: #667eea;
            margin-right: 8px;
            min-width: 110px;
        }
        .detail-value {
            color: #333;
            flex: 1;
        }
        .action-button {
            display: block;
            width: fit-content;
            margin: 30px auto;
            padding: 16px 40px;
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
            color: #ffffff;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            font-size: 16px;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            text-align: center;
        }
        .action-button:hover {
            box-shadow: 0 6px 20px rgba(255, 107, 107, 0.4);
        }
        .instructions-box {
            background-color: #e7f3ff;
            border-left: 4px solid #2196f3;
            padding: 20px;
            margin: 25px 0;
            border-radius: 6px;
        }
        .instructions-box h3 {
            margin: 0 0 15px 0;
            color: #2196f3;
            font-size: 16px;
            display: flex;
            align-items: center;
        }
        .instructions-box h3::before {
            content: "📝";
            margin-right: 10px;
        }
        .instructions-box ol {
            margin: 0;
            padding-left: 20px;
            color: #333;
        }
        .instructions-box li {
            margin-bottom: 8px;
        }
        .deadline-box {
            background: linear-gradient(135deg, #ffebee 0%, #ffcdd2 100%);
            border: 2px solid #ff6b6b;
            border-radius: 10px;
            padding: 20px;
            margin: 25px 0;
            text-align: center;
        }
        .deadline-box .icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        .deadline-box h3 {
            margin: 0 0 10px 0;
            color: #ff6b6b;
            font-size: 18px;
        }
        .deadline-box .time {
            font-size: 24px;
            font-weight: bold;
            color: #d32f2f;
            margin: 10px 0;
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
            background: linear-gradient(to right, transparent, #ff6b6b, transparent);
            margin: 25px 0;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="email-header">
            <div class="icon">⏰</div>
            <h1>Minutes of Meeting Reminder</h1>
            <p style="margin: 10px 0 0 0; opacity: 0.9;">Action Required</p>
        </div>
        
        <div class="email-body">
            <div class="greeting">
                Hello {{ $agentName ?? 'there' }}! 👋
            </div>
            
            <div class="alert-box">
                <div class="alert-content">
                    <h3>⚠️ Minutes of Meeting Not Submitted</h3>
                    <p>
                        You have a completed meeting that requires Minutes of Meeting (MOM) to be filled. 
                        The meeting ended more than 2 hours ago, and the MOM is still pending.
                    </p>
                </div>
            </div>

            <p style="color: #555; margin: 20px 0;">
                Please take a moment to document the meeting outcomes, decisions, and action items 
                while the details are still fresh in your mind.
            </p>

            <div class="meeting-card">
                <h2>{{ $meeting->title }}</h2>
                
                <div class="detail-row">
                    <div class="detail-icon">📅</div>
                    <div class="detail-label">Meeting Date:</div>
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
                    <div class="detail-value">
                        {{ $meeting->end_time->format('g:i A') }}
                        <small style="color: #999;">({{ $meeting->end_time->diffForHumans() }})</small>
                    </div>
                </div>

                <div class="detail-row">
                    <div class="detail-icon">⏱️</div>
                    <div class="detail-label">Duration:</div>
                    <div class="detail-value">{{ $meeting->duration }} minutes</div>
                </div>

                <div class="detail-row">
                    <div class="detail-icon">📋</div>
                    <div class="detail-label">Type:</div>
                    <div class="detail-value">{{ ucfirst(str_replace('_', ' ', $meeting->type)) }}</div>
                </div>

                @if($meeting->client)
                <div class="detail-row">
                    <div class="detail-icon">👤</div>
                    <div class="detail-label">Client:</div>
                    <div class="detail-value">
                        <strong>{{ $meeting->client->full_name }}</strong>
                    </div>
                </div>
                @endif

                @if($meeting->location)
                <div class="detail-row">
                    <div class="detail-icon">📍</div>
                    <div class="detail-label">Location:</div>
                    <div class="detail-value">
                        @if(filter_var($meeting->location, FILTER_VALIDATE_URL) || preg_match('/^(https?:\/\/|www\.)/i', $meeting->location))
                            <a href="{{ $meeting->location }}" 
                               style="color: #667eea; text-decoration: none; font-weight: 600; border-bottom: 2px solid #667eea; padding-bottom: 2px;"
                               target="_blank"
                               rel="noopener noreferrer">
                                🔗 {{ $meeting->location }}
                            </a>
                        @else
                            {{ $meeting->location }}
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <div class="deadline-box">
                <div class="icon">⏰</div>
                <h3>Time Since Meeting Ended</h3>
                <div class="time">
                    {{ $meeting->end_time->diffForHumans(null, true) }} ago
                </div>
                <p style="margin: 10px 0 0 0; color: #666; font-size: 14px;">
                    Please submit the Minutes of Meeting as soon as possible
                </p>
            </div>

            <div class="instructions-box">
                <h3>How to Submit Minutes of Meeting</h3>
                <ol>
                    <li>Click the "Add Minutes of Meeting" button below</li>
                    <li>Document key discussion points and decisions made</li>
                    <li>List action items with assigned responsibilities</li>
                    <li>Note any follow-up tasks or next steps</li>
                    <li>Save the meeting to update the MOM</li>
                </ol>
            </div>

            <a href="{{ route('crm.meetings.edit', $meeting->id) }}" class="action-button">
                📝 Add Minutes of Meeting
            </a>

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

            <div style="background-color: #fff3cd; border-radius: 8px; padding: 20px; margin: 25px 0; border-left: 4px solid #ffc107;">
                <p style="margin: 0; color: #856404; font-size: 14px;">
                    <strong>💡 Tip:</strong> Include key points, decisions, action items, and responsible persons. 
                    Be concise but comprehensive.
                </p>
            </div>
        </div>
        
        <div class="email-footer">
            <p><strong>AIS CRM System</strong></p>
            <p>This is an automated reminder. Please submit your MOM at your earliest convenience.</p>
            <p style="margin-top: 15px; color: #999; font-size: 12px;">
                © {{ date('Y') }} AIS Technologies. All rights reserved.
            </p>
        </div>
    </div>
</body>
</html>

