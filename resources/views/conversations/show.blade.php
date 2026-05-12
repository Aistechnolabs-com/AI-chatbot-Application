@extends('layouts.master')

@section('title', 'Conversation #' . ($conversationData['display_id'] ?? $conversationData['id']))

@section('content')
    <div class="content-wrapper">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <a href="{{ route('conversations.inbox', $conversationData['inbox_id']) }}"
                                class="btn-outline-secondary btn me-3">
                                <i class="mdi mdi-arrow-left"></i> Back to Inbox
                            </a>
                            <div class="flex-grow-1">
                                <h4 class="card-title mb-0">
                                    Conversation #{{ $conversationData['display_id'] ?? $conversationData['id'] }}
                                </h4>
                                <small class="text-muted">
                                    @if (isset($conversationData['meta']['sender']['name']))
                                        with {{ $conversationData['meta']['sender']['name'] }}
                                    @else
                                        Unknown Contact
                                    @endif
                                </small>
                            </div>
                            <div class="card-tools">
                                @php
                                    $statusColors = [
                                        'open' => 'success',
                                        'resolved' => 'secondary',
                                        'pending' => 'warning',
                                        'snoozed' => 'info',
                                    ];
                                    $status = $conversationData['status'] ?? 'unknown';
                                    $color = $statusColors[$status] ?? 'dark';
                                @endphp
                                <span class="badge badge-{{ $color }}">{{ ucfirst($status) }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Conversation Info Sidebar -->
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="mb-0">Conversation Details</h6>
                                    </div>
                                    <div class="card-body">
                                        <!-- Contact Info -->
                                        @if (isset($conversationData['meta']['sender']))
                                            <div class="mb-3">
                                                <h6>Contact Information</h6>
                                                <div class="d-flex align-items-center mb-2">
                                                    @if (isset($conversationData['meta']['sender']['avatar_url']))
                                                        <img src="{{ $conversationData['meta']['sender']['avatar_url'] }}"
                                                            alt="Avatar" class="rounded-circle me-2" width="40"
                                                            height="40">
                                                    @else
                                                        <div class="avatar-placeholder me-2"
                                                            style="width: 40px; height: 40px;">
                                                            <i class="mdi mdi-account"></i>
                                                        </div>
                                                    @endif
                                                    <div>
                                                        <div class="font-weight-bold">
                                                            {{ $conversationData['meta']['sender']['name'] ?? 'Unknown' }}
                                                        </div>
                                                        @if (isset($conversationData['meta']['sender']['email']))
                                                            <small
                                                                class="text-muted">{{ $conversationData['meta']['sender']['email'] }}</small>
                                                        @endif
                                                    </div>
                                                </div>
                                                @if (isset($conversationData['meta']['sender']['phone_number']) || ($client && $client->phone))
                                                    <p class="mb-1"><strong>Phone:</strong>
                                                        @if ($client && $client->phone)
                                                            {{ $client->formatted_phone ?? $client->phone }}
                                                        @else
                                                            {{ $conversationData['meta']['sender']['phone_number'] }}
                                                        @endif
                                                    </p>
                                                @endif

                                                @if ($client)
                                                    <div class="mt-3">
                                                        <!-- AI Assistant Settings Card -->
                                                        <div class="card ai-settings-card">
                                                            <div class="card-body p-4">
                                                                <div
                                                                    class="d-flex align-items-center justify-content-between">
                                                                    <div class="d-flex align-items-center">
                                                                        <div class="ai-icon me-3">
                                                                            <i class="mdi mdi-robot"></i>
                                                                        </div>
                                                                        <div>
                                                                            <h6 class="ai-title mb-1">AI Assistant Settings
                                                                            </h6>
                                                                            <div class="ai-description">
                                                                                <div class="ai-feature-label">AI Responses
                                                                                </div>
                                                                                <div class="ai-feature-desc">Enable/disable
                                                                                    AI assistance for contact</div>
                                                                                <div class="client-info">Client:
                                                                                    {{ $client->full_name }}</div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="ai-toggle-container">
                                                                        <div class="form-check form-switch">
                                                                            <input
                                                                                class="form-check-input ai-toggle-conversation"
                                                                                type="checkbox" role="switch"
                                                                                id="aiSwitchConv{{ $client->id }}"
                                                                                data-client-id="{{ $client->id }}"
                                                                                {{ $client->is_ai_active ? 'checked' : '' }}>
                                                                        </div>
                                                                        <div class="ai-status-indicator">
                                                                            <span
                                                                                class="status-badge {{ $client->is_ai_active ? 'active' : 'inactive' }}">
                                                                                {{ $client->is_ai_active ? 'Active' : 'Inactive' }}
                                                                            </span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="card-body py-3">
                                                            <div class="row g-3">
                                                                <div class="col-12 col-lg-6">
                                                                    <div class="client-info-item">
                                                                        <div class="d-flex align-items-center">
                                                                            <div class="info-icon me-2">
                                                                                <i class="mdi mdi-account-outline"></i>
                                                                            </div>
                                                                            <div class="flex-grow-1">
                                                                                <div class="info-label">Linked Client</div>
                                                                                <div class="info-value">
                                                                                    <a href="{{ route('crm.clients.show', $client) }}"
                                                                                        class="client-link">
                                                                                        {{ $client->full_name }}
                                                                                        <i
                                                                                            class="mdi mdi-open-in-new ms-1"></i>
                                                                                    </a>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <div class="col-12 col-lg-6">
                                                                    <div class="client-info-item">
                                                                        <div
                                                                            class="d-flex align-items-center justify-content-between">
                                                                            <div
                                                                                class="d-flex align-items-center flex-grow-1">
                                                                                <div class="info-icon me-2">
                                                                                    <i class="mdi mdi-tag-outline"></i>
                                                                                </div>
                                                                                <div>
                                                                                    <div class="info-label">Client Type
                                                                                    </div>
                                                                                    <div class="info-value">
                                                                                        <span
                                                                                            class="badge client-type-badge {{ $client->client_type === 'chatwoot' ? 'badge-chatwoot' : 'badge-general' }}">
                                                                                            <i
                                                                                                class="mdi {{ $client->client_type === 'chatwoot' ? 'mdi-chat' : 'mdi-account' }} me-1"></i>
                                                                                            {{ ucfirst($client->client_type) }}
                                                                                        </span>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <div class="client-status ms-2">
                                                                                <span
                                                                                    class="badge status-badge {{ $client->status === 'active' ? 'badge-active' : 'badge-inactive' }}">
                                                                                    <i
                                                                                        class="mdi {{ $client->status === 'active' ? 'mdi-check-circle' : 'mdi-pause-circle' }} me-1"></i>
                                                                                    <span
                                                                                        class="d-none d-sm-inline">{{ ucfirst($client->status) }}</span>
                                                                                    <span
                                                                                        class="d-sm-none">{{ $client->status === 'active' ? '✓' : '⏸' }}</span>
                                                                                </span>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            @if ($client->status === 'inactive')
                                                                <div class="alert alert-warning mt-3 mb-0 border-0">
                                                                    <div class="d-flex align-items-center">
                                                                        <i class="mdi mdi-alert-circle-outline me-2"></i>
                                                                        <div>
                                                                            <small class="fw-medium">Note:</small>
                                                                            <small class="ms-1">Client is inactive, but AI
                                                                                settings remain functional</small>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                            </div>
                                        @else
                                            <div class="mt-3 p-2 bg-warning bg-opacity-10 border border-warning rounded">
                                                <small class="text-warning">
                                                    <i class="mdi mdi-alert-outline me-1"></i>
                                                    No client record found for this contact.
                                                </small>
                                            </div>
                                        @endif
                                    </div>
                                    @endif

                                    <!-- Conversation Meta -->
                                    <div class="mb-3">
                                        <h6>Conversation Info</h6>
                                        <p class="mb-1"><strong>ID:</strong> {{ $conversationData['id'] }}</p>
                                        <p class="mb-1"><strong>Inbox ID:</strong> {{ $conversationData['inbox_id'] }}
                                        </p>
                                        <p class="mb-1"><strong>Status:</strong>
                                            <span class="badge badge-{{ $color }}">{{ ucfirst($status) }}</span>
                                        </p>
                                        @if (isset($conversationData['priority']) && $conversationData['priority'])
                                            <p class="mb-1"><strong>Priority:</strong>
                                                @php
                                                    $priorityColors = [
                                                        'urgent' => 'danger',
                                                        'high' => 'warning',
                                                        'medium' => 'info',
                                                        'low' => 'secondary',
                                                    ];
                                                    $priority = $conversationData['priority'];
                                                    $priorityColor = $priorityColors[$priority] ?? 'secondary';
                                                @endphp
                                                <span
                                                    class="badge badge-{{ $priorityColor }}">{{ ucfirst($priority) }}</span>
                                            </p>
                                        @endif
                                        @if (isset($conversationData['created_at']))
                                            <p class="mb-1"><strong>Created:</strong>
                                                {{ \Carbon\Carbon::parse($conversationData['created_at'])->format('M d, Y H:i') }}
                                            </p>
                                        @endif
                                        @if (isset($conversationData['last_activity_at']))
                                            <p class="mb-1"><strong>Last Activity:</strong>
                                                {{ \Carbon\Carbon::parse($conversationData['last_activity_at'])->diffForHumans() }}
                                            </p>
                                        @endif
                                        <p class="mb-1"><strong>Messages:</strong> {{ count($messages) }}</p>
                                    </div>

                                    <!-- Assignee -->
                                    @if (isset($conversationData['meta']['assignee']))
                                        <div class="mb-3">
                                            <h6>Assigned To</h6>
                                            <div class="d-flex align-items-center">
                                                @if (isset($conversationData['meta']['assignee']['avatar_url']))
                                                    <img src="{{ $conversationData['meta']['assignee']['avatar_url'] }}"
                                                        alt="Avatar" class="rounded-circle me-2" width="32"
                                                        height="32">
                                                @endif
                                                <div>
                                                    <div class="font-weight-bold">
                                                        {{ $conversationData['meta']['assignee']['name'] }}</div>
                                                    @if (isset($conversationData['meta']['assignee']['email']))
                                                        <small
                                                            class="text-muted">{{ $conversationData['meta']['assignee']['email'] }}</small>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Labels -->
                                    @if (isset($conversationData['labels']) && !empty($conversationData['labels']))
                                        <div class="mb-3">
                                            <h6>Labels</h6>
                                            @foreach ($conversationData['labels'] as $label)
                                                <span class="badge badge-secondary me-1">{{ $label['title'] }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Messages -->
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-header">
                                        <h6 class="mb-0">Messages ({{ count($messages) }})</h6>
                                    </div>
                                    <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                                        @if (empty($messages))
                                            <div class="alert alert-info text-center">
                                                <i class="mdi mdi-message-outline"></i>
                                                <p class="mb-0">No messages in this conversation yet.</p>
                                            </div>
                                        @else
                                            <div class="conversation-messages">
                                                @php
                                                    $lastDate = null;
                                                    $timezone = 'Asia/Kolkata'; // IST timezone
                                                @endphp
                                                @foreach ($messages as $message)
                                                    @php
                                                        $isOutgoing = $message['message_type'] == 'outgoing';
                                                        $senderName =
                                                            $message['sender']['name'] ??
                                                            ($isOutgoing ? 'Agent' : 'Customer');
                                                        $senderAvatar = $message['sender']['avatar_url'] ?? null;

                                                        // Parse message time in IST
                                                        $messageDateTime = \Carbon\Carbon::parse($message['created_at'])
                                                            ->setTimezone($timezone);

                                                        // Get date for grouping (YYYY-MM-DD in IST)
                                                        $messageDate = $messageDateTime->format('Y-m-d');

                                                        // Time only (for display below message)
                                                        $messageTime = $messageDateTime->format('g:i A'); // 12-hour format with AM/PM

                                                        // Check if we need to show date separator
                                                        $showDateSeparator = ($lastDate !== $messageDate);

                                                        // Format date for display
                                                        $today = \Carbon\Carbon::now($timezone)->format('Y-m-d');
                                                        $yesterday = \Carbon\Carbon::now($timezone)->subDay()->format('Y-m-d');

                                                        if ($messageDate === $today) {
                                                            $dateDisplay = 'Today';
                                                        } elseif ($messageDate === $yesterday) {
                                                            $dateDisplay = 'Yesterday';
                                                        } else {
                                                            $dateDisplay = $messageDateTime->format('d F Y'); // e.g., "4 February 2022"
                                                        }

                                                        // Update last date
                                                        if ($showDateSeparator) {
                                                            $lastDate = $messageDate;
                                                        }
                                                    @endphp

                                                    {{-- Date Separator (WhatsApp style) --}}
                                                    @if ($showDateSeparator)
                                                        <div class="date-separator">
                                                            <div class="date-separator-line"></div>
                                                            <span class="date-separator-text">{{ $dateDisplay }}</span>
                                                            <div class="date-separator-line"></div>
                                                        </div>
                                                    @endif

                                                    <div
                                                        class="message-item {{ $isOutgoing ? 'message-outgoing' : 'message-incoming' }}">
                                                        <div class="message-wrapper">
                                                            <!-- Contact/Customer Message (Left Side) -->
                                                            @if (!$isOutgoing)
                                                                <div class="message-bubble message-incoming-bubble">
                                                                    <div class="message-header">
                                                                        @if ($senderAvatar)
                                                                            <img src="{{ $senderAvatar }}" alt="Avatar"
                                                                                class="message-avatar">
                                                                        @else
                                                                            <div class="message-avatar-placeholder">
                                                                                <i class="mdi mdi-account"></i>
                                                                            </div>
                                                                        @endif
                                                                        <div class="message-sender-info">
                                                                            <span
                                                                                class="sender-name">{{ $senderName }}</span>
                                                                            <span
                                                                                class="message-time">{{ $messageTime }}</span>
                                                                        </div>
                                                                    </div>
                                                                    <div class="message-content">
                                                                        @if ($message['content_type'] == 'text')
                                                                            {!! nl2br(e($message['content'])) !!}
                                                                        @elseif($message['content_type'] == 'input_email')
                                                                            <em>Email: {{ $message['content'] }}</em>
                                                                        @elseif($message['content_type'] == 'cards')
                                                                            <em>Card message</em>
                                                                        @elseif($message['content_type'] == 'input_select')
                                                                            <em>Selection: {{ $message['content'] }}</em>
                                                                        @elseif(in_array($message['content_type'], ['image', 'file', 'audio', 'video']))
                                                                            @if (isset($message['attachments']) && !empty($message['attachments']))
                                                                                @foreach ($message['attachments'] as $attachment)
                                                                                    <div class="attachment">
                                                                                        @if ($message['content_type'] == 'image')
                                                                                            <img src="{{ $attachment['data_url'] }}"
                                                                                                alt="Attachment"
                                                                                                class="attachment-image">
                                                                                        @else
                                                                                            <a href="{{ $attachment['data_url'] }}"
                                                                                                target="_blank"
                                                                                                class="btn btn-outline-secondary">
                                                                                                <i
                                                                                                    class="mdi mdi-download"></i>
                                                                                                {{ $attachment['file_type'] ?? 'File' }}
                                                                                            </a>
                                                                                        @endif
                                                                                    </div>
                                                                                @endforeach
                                                                            @else
                                                                                <em>{{ ucfirst($message['content_type']) }}
                                                                                    attachment</em>
                                                                            @endif
                                                                        @else
                                                                            {{ $message['content'] }}
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            @else
                                                                <!-- Agent/User Message (Right Side) -->
                                                                <div class="message-bubble message-outgoing-bubble">
                                                                    <div class="message-content">
                                                                        @if ($message['content_type'] == 'text')
                                                                            {!! nl2br(e($message['content'])) !!}
                                                                        @elseif($message['content_type'] == 'input_email')
                                                                            <em>Email: {{ $message['content'] }}</em>
                                                                        @elseif($message['content_type'] == 'cards')
                                                                            <em>Card message</em>
                                                                        @elseif($message['content_type'] == 'input_select')
                                                                            <em>Selection: {{ $message['content'] }}</em>
                                                                        @elseif(in_array($message['content_type'], ['image', 'file', 'audio', 'video']))
                                                                            @if (isset($message['attachments']) && !empty($message['attachments']))
                                                                                @foreach ($message['attachments'] as $attachment)
                                                                                    <div class="attachment">
                                                                                        @if ($message['content_type'] == 'image')
                                                                                            <img src="{{ $attachment['data_url'] }}"
                                                                                                alt="Attachment"
                                                                                                class="attachment-image">
                                                                                        @else
                                                                                            <a href="{{ $attachment['data_url'] }}"
                                                                                                target="_blank"
                                                                                                class="btn btn-outline-secondary">
                                                                                                <i
                                                                                                    class="mdi mdi-download"></i>
                                                                                                {{ $attachment['file_type'] ?? 'File' }}
                                                                                            </a>
                                                                                        @endif
                                                                                    </div>
                                                                                @endforeach
                                                                            @else
                                                                                <em>{{ ucfirst($message['content_type']) }}
                                                                                    attachment</em>
                                                                            @endif
                                                                        @else
                                                                            {{ $message['content'] }}
                                                                        @endif
                                                                    </div>
                                                                    <div class="message-footer">
                                                                        <span
                                                                            class="message-time">{{ $messageTime }}</span>
                                                                        <span class="message-status">
                                                                            <i class="mdi mdi-check-all text-success"></i>
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .avatar-placeholder {
            background-color: #f0f0f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #666;
        }

        .conversation-messages {
            padding: 20px 0;
            background: #f8f9fa;
            border-radius: 8px;
        }

        /* WhatsApp-style Date Separator */
        .date-separator {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 30px 0 20px 0;
            padding: 0 20px;
        }

        .date-separator-line {
            flex: 1;
            height: 1px;
            background: linear-gradient(to right, transparent, #d1d5db, transparent);
        }

        .date-separator-text {
            padding: 6px 16px;
            background: #e9ecef;
            color: #6c757d;
            font-size: 12px;
            font-weight: 500;
            border-radius: 12px;
            margin: 0 15px;
            white-space: nowrap;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            letter-spacing: 0.3px;
        }

        .message-item {
            margin-bottom: 20px;
            animation: fadeIn 0.3s ease-in;
        }

        .message-wrapper {
            display: flex;
            flex-direction: column;
        }

        .message-outgoing {
            align-items: flex-end;
        }

        .message-incoming {
            align-items: flex-start;
        }

        .message-bubble {
            max-width: 75%;
            border-radius: 18px;
            padding: 12px 16px;
            position: relative;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            word-wrap: break-word;
        }

        .message-incoming-bubble {
            background: white;
            border: 1px solid #e9ecef;
            border-bottom-left-radius: 6px;
        }

        .message-outgoing-bubble {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            border-bottom-right-radius: 6px;
        }

        .message-header {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }

        .message-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            margin-right: 8px;
            object-fit: cover;
        }

        .message-avatar-placeholder {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 8px;
            font-size: 16px;
        }

        .message-sender-info {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .sender-name {
            font-weight: 600;
            font-size: 14px;
            color: #495057;
            margin-bottom: 2px;
        }

        .message-time {
            font-size: 11px;
            color: #6c757d;
            opacity: 0.8;
        }

        .message-outgoing .message-time {
            color: rgba(255, 255, 255, 0.8);
        }

        .message-content {
            font-size: 14px;
            line-height: 1.4;
        }

        .message-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 8px;
            font-size: 11px;
        }

        .message-status {
            margin-left: 8px;
        }

        .attachment {
            margin-top: 8px;
        }

        .attachment-image {
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        /* Message type indicators */
        .message-incoming-bubble::before {
            content: '';
            position: absolute;
            left: -8px;
            bottom: 0;
            width: 0;
            height: 0;
            border: 8px solid transparent;
            border-right-color: white;
            border-left: 0;
            border-bottom: 0;
        }

        .message-outgoing-bubble::after {
            content: '';
            position: absolute;
            right: -8px;
            bottom: 0;
            width: 0;
            height: 0;
            border: 8px solid transparent;
            border-left-color: #007bff;
            border-right: 0;
            border-bottom: 0;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .message-bubble {
                max-width: 85%;
            }

            .conversation-messages {
                padding: 15px 10px;
            }
        }

        /* Hover effects */
        .message-bubble:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: all 0.2s ease;
        }

        /* Scrollbar styling */
        .card-body::-webkit-scrollbar {
            width: 6px;
        }

        .card-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .card-body::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 3px;
        }

        .card-body::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        /* AI Assistant Settings Styles - Modern Purple Theme */
        .ai-settings-card {
            border-radius: 16px;
            border: 1px solid #e0e0e0;
            background: #fafafa;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .ai-settings-card:hover {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        .ai-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #8b5cf6 0%, #a855f7 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }

        .ai-title {
            color: #1f2937;
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 4px;
        }

        .ai-feature-label {
            color: #374151;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .ai-feature-desc {
            color: #6b7280;
            font-size: 12px;
            margin-bottom: 4px;
        }

        .client-info {
            color: #8b5cf6;
            font-size: 12px;
            font-weight: 500;
        }

        .ai-toggle-container {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 8px;
        }

        .ai-toggle-container .form-check-input {
            width: 48px;
            height: 24px;
            border-radius: 12px;
            background-color: #d1d5db;
            border: none;
            transition: all 0.3s ease;
        }

        .ai-toggle-container .form-check-input:checked {
            background-color: #8b5cf6;
            border-color: #8b5cf6;
        }

        .ai-toggle-container .form-check-input:focus {
            border-color: #8b5cf6;
            box-shadow: 0 0 0 0.2rem rgba(139, 92, 246, 0.25);
        }

        .status-badge {
            font-size: 11px;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-badge.active {
            background-color: #10b981;
            color: white;
        }

        .status-badge.inactive {
            background-color: #6b7280;
            color: white;
        }

        .status-badge.updating {
            background-color: #f59e0b;
            color: white;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.7;
            }
        }

        .ai-icon-wrapper {
            width: 36px;
            height: 36px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
        }

        .ai-icon-wrapper i {
            font-size: 18px;
        }

        .ai-switch-wrapper .form-check-input {
            transform: scale(1.4);
            border: 2px solid rgba(255, 255, 255, 0.3);
            background-color: rgba(255, 255, 255, 0.1);
        }

        .ai-switch-wrapper .form-check-input:checked {
            background-color: #28a745;
            border-color: #28a745;
        }

        .ai-switch-wrapper .form-check-input:focus {
            border-color: rgba(255, 255, 255, 0.5);
            box-shadow: 0 0 0 0.25rem rgba(255, 255, 255, 0.25);
        }

        .ai-status-badge {
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .badge-success {
            background: linear-gradient(135deg, #28a745, #20c997) !important;
            border-color: rgba(255, 255, 255, 0.2);
            color: white !important;
        }

        .badge-secondary {
            background: linear-gradient(135deg, #6c757d, #495057) !important;
            border-color: rgba(255, 255, 255, 0.2);
            color: white !important;
        }

        .client-info-item {
            background: rgba(0, 0, 0, 0.02);
            padding: 15px;
            border-radius: 8px;
            border: 1px solid rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            height: 100%;
        }

        .client-info-item:hover {
            background: rgba(0, 0, 0, 0.04);
            border-color: rgba(0, 0, 0, 0.1);
        }

        .info-icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            font-size: 14px;
            flex-shrink: 0;
        }

        .info-label {
            font-size: 0.75rem;
            color: #6c757d;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .info-value {
            font-weight: 600;
            color: #333;
            font-size: 0.875rem;
        }

        .client-link {
            color: #007bff;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .client-link:hover {
            color: #0056b3;
            text-decoration: underline;
        }

        .client-link i {
            font-size: 0.75rem;
            opacity: 0.7;
        }

        .client-type-badge,
        .status-badge {
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .badge-chatwoot {
            background: linear-gradient(135deg, #17a2b8, #138496) !important;
            color: white !important;
        }

        .badge-general {
            background: linear-gradient(135deg, #6f42c1, #5a2d91) !important;
            color: white !important;
        }

        .badge-active {
            background: linear-gradient(135deg, #28a745, #20c997) !important;
            color: white !important;
        }

        .badge-inactive {
            background: linear-gradient(135deg, #6c757d, #495057) !important;
            color: white !important;
        }

        /* Responsive adjustments */
        @media (max-width: 576px) {
            .ai-control-card .card-header {
                padding: 15px !important;
            }

            .ai-icon-wrapper {
                width: 30px;
                height: 30px;
            }

            .ai-icon-wrapper i {
                font-size: 14px;
            }

            .ai-switch-wrapper .form-check-input {
                transform: scale(1.2);
            }

            .client-info-item {
                padding: 12px;
            }

            .info-icon {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }

            .info-label {
                font-size: 0.7rem;
            }

            .info-value {
                font-size: 0.8rem;
            }
        }

        @media (max-width: 768px) {
            .ai-control-card .card-body .row>div {
                margin-bottom: 10px;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle AI toggle switch in conversation view
            const aiToggleConversation = document.querySelector('.ai-toggle-conversation');

            if (aiToggleConversation) {
                aiToggleConversation.addEventListener('change', function() {
                    const clientId = this.getAttribute('data-client-id');
                    const isChecked = this.checked;
                    const statusBadge = document.querySelector('.status-badge');

                    // Disable toggle while processing
                    this.disabled = true;

                    // Show loading state
                    if (statusBadge) {
                        statusBadge.textContent = 'Updating...';
                        statusBadge.className = 'status-badge updating';
                    }

                    // Send AJAX request
                    fetch(`/crm/clients/${clientId}/toggle-ai`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                    .getAttribute('content')
                            },
                            body: JSON.stringify({})
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                // Update status badge
                                if (statusBadge) {
                                    statusBadge.textContent = data.is_ai_active ? 'Active' : 'Inactive';
                                    statusBadge.className = data.is_ai_active ? 'status-badge active' :
                                        'status-badge inactive';
                                }

                                // Show success message
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Success!',
                                        text: `AI Assistant ${data.is_ai_active ? 'enabled' : 'disabled'} for ${data.client.name}`,
                                        showConfirmButton: false,
                                        timer: 2000,
                                        toast: true,
                                        position: 'top-end'
                                    });
                                }

                                console.log('AI status updated:', data);
                            } else {
                                // Revert toggle state on error
                                this.checked = !isChecked;

                                if (statusBadge) {
                                    statusBadge.textContent = !isChecked ? 'Active' : 'Inactive';
                                    statusBadge.className = !isChecked ? 'status-badge active' :
                                        'status-badge inactive';
                                }

                                // Show error message
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error!',
                                        text: data.message || 'Failed to update AI status',
                                        showConfirmButton: false,
                                        timer: 3000,
                                        toast: true,
                                        position: 'top-end'
                                    });
                                }
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);

                            // Revert toggle state on error
                            this.checked = !isChecked;

                            if (statusBadge) {
                                statusBadge.textContent = !isChecked ? 'Active' : 'Inactive';
                                statusBadge.className = !isChecked ? 'status-badge active' :
                                    'status-badge inactive';
                            }

                            // Show error message
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error!',
                                    text: 'Network error occurred',
                                    showConfirmButton: false,
                                    timer: 3000,
                                    toast: true,
                                    position: 'top-end'
                                });
                            }
                        })
                        .finally(() => {
                            // Re-enable toggle
                            this.disabled = false;
                        });
                });
            }
            // Auto-scroll to bottom of messages
            const messagesContainer = document.querySelector('.card-body');
            if (messagesContainer) {
                messagesContainer.scrollTop = messagesContainer.scrollHeight;
            }

            // Real-time messaging system
            const conversationId = {{ $conversationData['id'] }};
            let lastMessageId = {{ $messages ? (count($messages) > 0 ? end($messages)['id'] ?? 0 : 0) : 0 }};
            let isPolling = false;

            // Function to scroll to bottom
            function scrollToBottom() {
                if (messagesContainer) {
                    messagesContainer.scrollTop = messagesContainer.scrollHeight;
                }
            }

            // Store last date for date separator logic
            let lastDisplayedDate = null;

            // Function to format message time (time only)
            function formatMessageTime(dateString) {
                const date = new Date(dateString);
                // Convert to IST
                const istDate = new Date(date.toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
                return istDate.toLocaleString('en-US', {
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                });
            }

            // Function to get date string (YYYY-MM-DD in IST)
            function getDateString(dateString) {
                const date = new Date(dateString);
                const istDate = new Date(date.toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
                return istDate.toISOString().split('T')[0];
            }

            // Function to format date for display
            function formatDateDisplay(dateString) {
                const date = new Date(dateString);
                const istDate = new Date(date.toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
                const today = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Kolkata' }));
                const yesterday = new Date(today);
                yesterday.setDate(yesterday.getDate() - 1);

                const messageDateStr = istDate.toDateString();
                const todayStr = today.toDateString();
                const yesterdayStr = yesterday.toDateString();

                if (messageDateStr === todayStr) {
                    return 'Today';
                } else if (messageDateStr === yesterdayStr) {
                    return 'Yesterday';
                } else {
                    return istDate.toLocaleDateString('en-GB', {
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                }
            }

            // Function to create date separator HTML
            function createDateSeparator(dateString) {
                const dateDisplay = formatDateDisplay(dateString);
                return `
                    <div class="date-separator">
                        <div class="date-separator-line"></div>
                        <span class="date-separator-text">${dateDisplay}</span>
                        <div class="date-separator-line"></div>
                    </div>
                `;
            }

            // Function to create message HTML
            function createMessageHTML(message, includeDateSeparator = false) {
                const isOutgoing = message.message_type === 'outgoing';
                const senderName = message.sender?.name || (isOutgoing ? 'Agent' : 'Customer');
                const senderAvatar = message.sender?.avatar_url || null;
                const messageTime = formatMessageTime(message.created_at);

                // Check if we need a date separator
                const messageDate = getDateString(message.created_at);
                let dateSeparatorHTML = '';

                if (includeDateSeparator && lastDisplayedDate !== messageDate) {
                    dateSeparatorHTML = createDateSeparator(message.created_at);
                    lastDisplayedDate = messageDate;
                }

                return `
            ${dateSeparatorHTML}
            <div class="message-item ${isOutgoing ? 'message-outgoing' : 'message-incoming'}">
                <div class="message-wrapper">
                    ${!isOutgoing ? `
                            <!-- Contact/Customer Message (Left Side) -->
                            <div class="message-content-left">
                                <div class="message-avatar">
                                    ${senderAvatar ?
                                        `<img src="${senderAvatar}" alt="${senderName}" class="avatar-img">` :
                                        `<div class="avatar-placeholder">${senderName.charAt(0).toUpperCase()}</div>`
                                    }
                                </div>
                                <div class="message-bubble message-bubble-incoming">
                                    <div class="message-header">
                                        <span class="sender-name">${senderName}</span>
                                        <span class="message-time">${messageTime}</span>
                                    </div>
                                    <div class="message-text">${message.content}</div>
                                </div>
                            </div>
                        ` : `
                            <!-- Agent Message (Right Side) -->
                            <div class="message-content-right">
                                <div class="message-bubble message-bubble-outgoing">
                                    <div class="message-header">
                                        <span class="message-time">${messageTime}</span>
                                        <span class="sender-name">${senderName}</span>
                                    </div>
                                    <div class="message-text">${message.content}</div>
                                </div>
                                <div class="message-avatar">
                                    ${senderAvatar ?
                                        `<img src="${senderAvatar}" alt="${senderName}" class="avatar-img">` :
                                        `<div class="avatar-placeholder">${senderName.charAt(0).toUpperCase()}</div>`
                                    }
                                </div>
                            </div>
                        `}
                </div>
            </div>
        `;
            }

            // Function to add new message to the conversation
            function addNewMessage(message) {
                const messagesContainer = document.querySelector('.conversation-messages');
                if (messagesContainer) {
                    const messageHTML = createMessageHTML(message, true); // Enable date separator for new messages
                    messagesContainer.insertAdjacentHTML('beforeend', messageHTML);
                    scrollToBottom();

                    // Update last message ID
                    lastMessageId = Math.max(lastMessageId, message.id);

                    // Show notification
                    showNotification(`New message from ${message.sender?.name || 'Contact'}`);
                }
            }

            // Function to show notification
            function showNotification(message) {
                // Create a simple toast notification
                const notification = document.createElement('div');
                notification.className = 'alert alert-info alert-dismissible fade show position-fixed';
                notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                notification.innerHTML = `
            <i class="mdi mdi-message-text"></i> ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
                document.body.appendChild(notification);

                // Auto-remove after 3 seconds
                setTimeout(() => {
                    if (notification.parentNode) {
                        notification.remove();
                    }
                }, 3000);
            }

            // Polling function to check for new messages
            function pollForNewMessages() {
                if (isPolling) return;

                isPolling = true;

                fetch(`/realtime/conversation/${conversationId}/messages?last_message_id=${lastMessageId}`, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                'content')
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.messages && data.messages.length > 0) {
                            data.messages.forEach(message => {
                                addNewMessage(message);
                            });
                            lastMessageId = data.last_message_id;
                        }
                    })
                    .catch(error => {
                        console.error('Error polling for messages:', error);
                    })
                    .finally(() => {
                        isPolling = false;
                    });
            }

            // Start polling every 3 seconds
            const pollingInterval = setInterval(pollForNewMessages, 3000);

            // Alternative: Server-Sent Events (comment out polling if using this)
            /*
            function startSSE() {
                const eventSource = new EventSource(`/realtime/conversation/${conversationId}/stream?last_message_id=${lastMessageId}`);

                eventSource.onmessage = function(event) {
                    const data = JSON.parse(event.data);

                    if (data.type === 'new_message') {
                        addNewMessage(data.message);
                    } else if (data.type === 'heartbeat') {
                        console.log('SSE heartbeat:', data.timestamp);
                    }
                };

                eventSource.onerror = function(event) {
                    console.error('SSE error:', event);
                    eventSource.close();

                    // Fallback to polling if SSE fails
                    setTimeout(() => {
                        const pollingInterval = setInterval(pollForNewMessages, 3000);
                    }, 5000);
                };

                // Close SSE when page is unloaded
                window.addEventListener('beforeunload', function() {
                    eventSource.close();
                });
            }

            // Start SSE
            startSSE();
            */

            // Clean up on page unload
            window.addEventListener('beforeunload', function() {
                if (pollingInterval) {
                    clearInterval(pollingInterval);
                }
            });

            // Visual indicator for real-time status
            const statusIndicator = document.createElement('div');
            statusIndicator.className = 'realtime-status';
            statusIndicator.innerHTML = '<i class="mdi mdi-circle text-success"></i> Live';
            statusIndicator.style.cssText =
                'position: fixed; top: 10px; right: 10px; background: rgba(255,255,255,0.9); padding: 5px 10px; border-radius: 15px; font-size: 12px; z-index: 1000;';
            document.body.appendChild(statusIndicator);
        });
    </script>
@endsection
