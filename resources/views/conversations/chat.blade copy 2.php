@extends('layouts.master')

@section('title', 'Conversations')

@section('content')
    <div class="content-wrapper">
        <div class="chat-container">
            <!-- Chatwoot User Info Bar -->
            <div class="chatwoot-user-bar">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-account-circle text-white me-2" style="font-size: 24px;"></i>
                        <div>
                            <small class="text-white-50 d-block" style="font-size: 10px;">CRM User</small>
                            <strong class="text-white" style="font-size: 13px;">{{ Auth::user()->name }}</strong>
                        </div>
                    </div>

                    <div class="text-white-50" style="font-size: 20px;">→</div>

                    <div class="d-flex align-items-center">
                        <i class="mdi mdi-chat-processing text-success me-2" style="font-size: 24px;"></i>
                        <div>
                            <small class="text-white-50 d-block" style="font-size: 10px;">Chatwoot Agent</small>
                            <strong class="text-white"
                                style="font-size: 13px;">{{ $chatwootAuth->chatwoot_user_name ?? $chatwootAuth->chatwoot_email }}</strong>
                        </div>
                    </div>
                </div>
                <form action="{{ route('chatwoot.logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-light" title="Logout from Chatwoot">
                        <i class="mdi mdi-logout me-1"></i>
                    </button>
                </form>
            </div>

            <!-- Channel Tabs -->
            <div class="channel-tabs-container">
                <div class="channel-tabs" id="channelTabs">
                    <!-- Tabs will be populated by JavaScript -->
                </div>
            </div>

            <!-- Main Chat Interface -->
            <div class="chat-interface">
                <!-- Sidebar with Conversations List -->
                <div class="conversations-sidebar" id="conversationsList">
                    <div class="sidebar-header">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="sidebar-title mb-0">Conversations</h5>
                            <button class="btn btn-sm btn-success" onclick="syncConversations()" title="Sync Conversations">
                                <i class="mdi mdi-sync"></i>
                            </button>
                        </div>
                        <div class="search-container">
                            <input type="text" class="form-control search-input" placeholder="Search conversations..."
                                id="searchConversations">
                            <i class="mdi mdi-magnify search-icon"></i>
                        </div>
                    </div>

                    <div class="conversations-list" id="conversationsContainer">
                        <!-- Conversations will be populated by JavaScript -->
                    </div>
                </div>

                <!-- Chat Messages Area -->
                <div class="chat-messages-area" id="chatArea">
                    <div class="chat-header" id="chatHeader" style="display: none;">
                        <div class="contact-info">
                            <i class="fa fa-arrow-left back-btn" aria-hidden="true"></i>
                            <div class="contact-avatar">
                                <img id="contactAvatar" src="" alt="Avatar" style="display: none;">
                                <div class="avatar-placeholder" id="avatarPlaceholder">
                                    <i class="mdi mdi-account"></i>
                                </div>
                            </div>
                            <div class="contact-details">
                                <h6 class="contact-name" id="contactName">Select a conversation</h6>
                                <small class="contact-status" id="contactStatus">Online</small>
                            </div>
                        </div>
                        <div class="chat-actions">
                            <button class="btn btn-primary btn-sm" id="assignToMeBtn" title="Assign to Me"
                                style="display: none;">
                                <i class="mdi mdi-account-plus"></i> Assign to Me
                            </button>
                            {{-- <button class="btn btn-outline-light btn-sm" title="More actions">
                            <i class="mdi mdi-dots-vertical"></i>
                        </button> --}}
                        </div>
                    </div>

                    <div class="messages-container" id="messagesContainer">
                        <div class="welcome-message">
                            <div class="welcome-content">
                                <i class="mdi mdi-message-text-outline welcome-icon"></i>
                                <h5>Welcome to Conversations</h5>
                                <p>Select a conversation from the sidebar to start chatting</p>
                            </div>
                        </div>
                    </div>

                    <div class="message-input-area" id="messageInputArea" style="display: none;">
                        <div class="input-container">
                            {{-- <button class="btn btn-outline-secondary attachment-btn" title="Attach file">
                            <i class="mdi mdi-paperclip"></i>
                        </button> --}}
                            <input type="text" class="form-control message-input" placeholder="Type a message..."
                                id="messageInput">
                            <button class="btn btn-primary send-btn" id="sendButton" title="Send as User">
                                <i class="mdi mdi-send"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .chat-container {
            height: calc(100vh - 120px);
            display: flex;
            flex-direction: column;
            background: #f8f9fa;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        /* Chatwoot User Info Bar */
        .chatwoot-user-bar {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            padding: 12px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .chatwoot-user-bar .btn-outline-light {
            border-color: rgba(255, 255, 255, 0.3);
            color: white;
            font-size: 13px;
            padding: 6px 16px;
            transition: all 0.3s ease;
        }

        .chatwoot-user-bar .btn-outline-light:hover {
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-1px);
        }

        /* Channel Tabs */
        .channel-tabs-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 0;
            position: relative;
        }

        .channel-tabs-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.1);
            pointer-events: none;
        }

        .channel-tabs {
            display: flex;
            overflow-x: auto;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: relative;
            z-index: 1;
        }

        .channel-tab {
            padding: 15px 25px;
            color: rgba(255, 255, 255, 0.8);
            cursor: pointer;
            border-bottom: 3px solid transparent;
            white-space: nowrap;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 14px;
            position: relative;
            min-width: auto;
            justify-content: center;
        }

        .channel-tab:hover {
            color: white;
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-1px);
        }

        .channel-tab.active {
            color: white;
            border-bottom-color: #00bcd4;
            background: rgba(255, 255, 255, 0.2);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .channel-tab .channel-icon {
            font-size: 18px;
        }

        .channel-tab .channel-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 12px;
            margin-left: 4px;
        }

        /* Main Chat Interface */
        .chat-interface {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Conversations Sidebar */
        .conversations-sidebar {
            width: 350px;
            background: white;
            border-right: 1px solid #e9ecef;
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
        }

        .sidebar-title {
            margin: 0 0 15px 0;
            font-weight: 600;
            color: #2c3e50;
        }

        .search-container {
            position: relative;
        }

        .search-input {
            padding-left: 40px;
            border-radius: 20px;
            border: 1px solid #e9ecef;
            height: 40px;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
        }

        .conversation-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f8f9fa;
            cursor: pointer;
            transition: background-color 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .conversation-item:hover {
            background: #f8f9fa;
        }

        .conversation-item.active {
            background: #e3f2fd;
            border-right: 3px solid #2196f3;
        }

        .conversation-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #6f42c1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 16px;
            flex-shrink: 0;
        }

        .conversation-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .conversation-details {
            flex: 1;
            overflow: hidden;
        }

        .conversation-name {
            font-weight: 600;
            color: #2c3e50;
            margin: 0 0 2px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            font-size: 14px;
        }

        .conversation-preview {
            color: #6c757d;
            font-size: 13px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin: 0;
        }

        .conversation-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }

        .conversation-time {
            font-size: 11px;
            color: #9e9e9e;
            white-space: nowrap;
        }

        .conversation-status {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .status-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
        }

        .status-indicator.online {
            background: #4caf50;
        }

        .status-indicator.offline {
            background: #9e9e9e;
        }

        .unread-count {
            background: #6f42c1;
            color: white;
            font-size: 11px;
            padding: 2px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
        }

        /* Chat Messages Area */
        .chat-messages-area {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: white;
            overflow-y: auto;
        }

        .chat-header {
            padding: 15px 20px;
            background: white;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .contact-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .contact-avatar {
            width: 40px;
            height: 40px;
            position: relative;
        }

        .contact-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .avatar-placeholder {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #6f42c1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
        }

        .contact-details {
            display: flex;
            flex-direction: column;
        }

        .contact-name {
            margin: 0;
            font-weight: 600;
            color: #2c3e50;
            font-size: 16px;
        }

        .contact-status {
            color: #4caf50;
            font-size: 12px;
            margin: 0;
        }

        .messages-container {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
        }

        .welcome-message {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
        }

        .welcome-content {
            text-align: center;
            color: #6c757d;
        }

        .welcome-icon {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        .message-group {
            margin-bottom: 20px;
        }

        .message-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 8px;
        }

        .message-item.outgoing {
            flex-direction: row-reverse;
        }

        .message-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #6f42c1;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            flex-shrink: 0;
        }

        .message-content {
            max-width: 60%;
        }

        .message-bubble {
            padding: 12px 16px;
            border-radius: 20px;
            margin-bottom: 4px;
            word-wrap: break-word;
            max-width: 100%;
            position: relative;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .message-item:not(.outgoing) .message-bubble {
            background: #ffffff;
            border: 1px solid #e3e3e8;
            border-bottom-left-radius: 6px;
            color: #2c3e50;
        }

        .message-item.outgoing .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 6px;
            box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
        }

        .message-time {
            font-size: 11px;
            color: #9e9e9e;
            text-align: right;
        }

        .message-item.outgoing .message-time {
            text-align: left;
        }

        /* Message Input */
        .message-input-area {
            padding: 15px 20px;
            background: white;
            border-top: 1px solid #e9ecef;
        }

        .input-container {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f8f9fa;
            border-radius: 24px;
            padding: 8px;
        }

        .message-input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 8px 12px;
            font-size: 14px;
        }

        .message-input:focus {
            outline: none;
            box-shadow: none;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .chat-interface {
                flex-direction: column;
            }

            .conversations-sidebar {
                width: 100%;
                height: 100%;
            }

            .channel-tab {
                padding: 10px 15px;
            }

            .chat-container {
                height: calc(100vh - 10px);
            }

            .send-btn {
                padding: 10px;
            }
        }

        /* Loading States */
        .loading {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            color: #6c757d;
        }

        .loading i {
            animation: spin 1s linear infinite;
            margin-right: 8px;
        }

        @keyframes spin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }

        .empty-state-content {
            max-width: 300px;
            margin: 0 auto;
        }

        .empty-state-content .mdi-48px {
            font-size: 48px;
        }

        .empty-state-content h5 {
            margin-bottom: 10px;
            font-weight: 600;
        }

        .empty-state-content p {
            font-size: 14px;
            line-height: 1.5;
        }

        .empty-state-content .btn {
            margin-top: 10px;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
    </style>

    <script>
        class ConversationChat {
            constructor() {
                this.currentChannel = null;
                this.activeConversation = null;
                this.channels = [];
                this.conversations = [];
                this.presenceChannel = null; // presence-conversation.{id}
                this.privateChannel = null; // private-conversation.{id}
                this.conversationListChannel = null; // General conversation list updates
                this.typingTimeout = null;
                this.isTyping = false;
                this.currentUserId = null; // Current user ID

                this.init();
            }

            async init() {
                // Debug Echo connection
                if (window.Echo) {
                    console.log('Echo is available:', window.Echo);

                    // Add connection event listeners
                    window.Echo.connector.pusher.connection.bind('connected', () => {
                        console.log('WebSocket connected successfully');
                    });

                    window.Echo.connector.pusher.connection.bind('disconnected', () => {
                        console.log('WebSocket disconnected');
                    });

                    window.Echo.connector.pusher.connection.bind('error', (error) => {
                        console.error('WebSocket connection error:', error);
                    });

                    window.Echo.connector.pusher.connection.bind('state_change', (states) => {
                        console.log('WebSocket state change:', states);
                    });
                } else {
                    console.error('Echo is not available - WebSocket functionality will not work');
                }

                await this.loadChannels();
                await this.loadCurrentUser();
                this.bindDomEvents();
                this.joinGeneralChannels();
                // No polling — real-time takes over
            }

            async loadCurrentUser() {
                try {
                    const response = await fetch('/api/user');
                    if (response.ok) {
                        const user = await response.json();
                        this.currentUserId = user.id;
                    }
                } catch (error) {
                    console.error('Failed to load current user:', error);
                }
            }


            /* ---------- Initial data over HTTP (kept) ---------- */
            async loadChannels() {
                try {
                    const res = await fetch('/conversations/api/channels');
                    const data = await res.json();
                    if (data.success) {
                        this.channels = data.channels;
                        this.renderChannelTabs();
                        if (this.channels.length > 0) this.selectChannel(this.channels[0].id);
                    }
                } catch (e) {
                    console.error(e);
                }
            }

            renderChannelTabs() {
                const tabsContainer = document.getElementById('channelTabs');
                if (this.channels.length === 0) {
                    tabsContainer.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-content">
                            <i class="mdi mdi-message-outline mdi-48px text-muted mb-3"></i>
                            <h5 class="text-muted">No channels available</h5>
                            <p class="text-muted mb-3">No channels have been configured yet. Sync with Chatwoot to import channels and conversations.</p>
                            <button class="btn btn-primary" onclick="syncChannelsAndConversations()">
                                <i class="mdi mdi-sync"></i> Sync Channels & Conversations
                            </button>
                        </div>
                    </div>
                `;
                    return;
                }
                tabsContainer.innerHTML = this.channels.map(channel => `
                <div class="channel-tab" data-channel-id="${channel.id}">
                    <i class="channel-icon mdi ${channel.icon}"></i>
                    <span>${channel.name}</span>
                    ${channel.count > 0 ? `<span class="channel-count">${channel.count}</span>` : ''}
                </div>
            `).join('');
            }

            async selectChannel(channelId) {
                document.querySelectorAll('.channel-tab').forEach(t => t.classList.remove('active'));
                document.querySelector(`[data-channel-id="${channelId}"]`)?.classList.add('active');

                // Clear active conversation when switching channels
                this.activeConversation = null;
                this.leaveRealtimeChannels();
                this.clearChatInterface();

                this.currentChannel = channelId;
                await this.loadConversations(channelId);
            }

            async loadConversations(channelId) {
                if ($(window).width() < 768) {
                    $('#conversationsList').removeClass('d-none');
                    $('.chat-messages-area').addClass('d-none');
                }else{
                    $('#conversationsList').removeClass('d-none');
                    $('.chat-messages-area').removeClass('d-none');
                }
                const container = document.getElementById('conversationsContainer');
                container.innerHTML =
                    '<div class="loading"><i class="mdi mdi-loading mdi-spin"></i> Loading conversations...</div>';
                try {
                    const res = await fetch(`/conversations/api/channel/${channelId}/conversations`);
                    const data = await res.json();
                    if (data.success) {
                        this.conversations = data.conversations;
                        this.renderConversations();
                    } else {
                        container.innerHTML =
                            '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading conversations</h6></div>';
                    }
                } catch (e) {
                    container.innerHTML =
                        '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading conversations</h6></div>';
                }
            }

            renderConversations() {
                const container = document.getElementById('conversationsContainer');
                if (this.conversations.length === 0) {
                    container.innerHTML = `
                    <div class="empty-state">
                        <i class="mdi mdi-message-outline"></i>
                        <h6>No conversations</h6>
                        <p>No conversations found in this channel</p>
                    </div>`;
                    return;
                }
                container.innerHTML = this.conversations.map(c => `
                <div class="conversation-item" data-conversation-id="${c.id}">
                    <div class="conversation-avatar">
                        ${c.contact.avatar ? `<img src="${c.contact.avatar}" alt="Avatar">` : this.getInitials(c.contact.name)}
                    </div>
                    <div class="conversation-details">
                        <h6 class="conversation-name">${c.contact.name}</h6>
                        <p class="conversation-preview">${c.preview || 'No messages yet'}</p>
                    </div>
                    <div class="conversation-meta">
                        <span class="conversation-time">${this.formatTime(c.last_activity)}</span>
                        <div class="conversation-status">
                            <div class="status-indicator ${c.status === 'open' ? 'online' : 'offline'}"></div>
                            ${c.unread_count > 0 ? `<span class="unread-count">${c.unread_count}</span>` : ''}
                        </div>
                    </div>
                </div>
            `).join('');
            }

            async selectConversation(conversationId) {

                if ($(window).width() < 768) {
                    $('#conversationsList').addClass('d-none');
                    $('.chat-messages-area').removeClass('d-none');
                }else{
                    $('#conversationsList').removeClass('d-none');
                    $('.chat-messages-area').removeClass('d-none');
                }
                document.querySelectorAll('.conversation-item').forEach(i => i.classList.remove('active'));
                document.querySelector(`[data-conversation-id="${conversationId}"]`)?.classList.add('active');

                this.activeConversation = conversationId;

                // Unsubscribe from previous channels
                this.leaveRealtimeChannels();

                // Subscribe to this conversation's channels
                this.joinRealtimeChannels(conversationId);

                await this.loadMessages(conversationId);
                await this.checkAssignmentStatus(conversationId);
                this.showChatInterface();
            }

            async loadMessages(conversationId) {
                const messagesContainer = document.getElementById('messagesContainer');
                messagesContainer.innerHTML =
                    '<div class="loading"><i class="mdi mdi-loading mdi-spin"></i> Loading messages...</div>';

                try {
                    const res = await fetch(`/conversations/api/conversation/${conversationId}/messages`);
                    const data = await res.json();
                    if (data.success) {
                        this.renderMessages(data.messages);
                        this.updateChatHeader(data.conversation);

                        // mark as read once viewed
                        this.markConversationAsRead(conversationId);
                    } else {
                        messagesContainer.innerHTML =
                            '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading messages</h6></div>';
                    }
                } catch (e) {
                    messagesContainer.innerHTML =
                        '<div class="empty-state"><i class="mdi mdi-alert-circle"></i><h6>Error loading messages</h6></div>';
                }
            }

            renderMessages(messages) {
                const container = document.getElementById('messagesContainer');
                if (messages.length === 0) {
                    container.innerHTML = `
                    <div class="empty-state">
                        <i class="mdi mdi-message-outline"></i>
                        <h6>No messages</h6>
                        <p>Start a conversation</p>
                    </div>`;
                    return;
                }
                container.innerHTML = messages.map(m => `
                <div class="message-item ${m.message_type}">
                    <div class="message-avatar">${this.getInitials(m.sender.name)}</div>
                    <div class="message-content">
                        <div class="message-bubble">${m.content}</div>
                        <div class="message-time">${this.formatTime(m.created_at)}</div>
                    </div>
                </div>
            `).join('');
                container.scrollTop = container.scrollHeight;
            }

            async checkAssignmentStatus(conversationId) {
                try {
                    const response = await fetch(`/conversations/api/conversation/${conversationId}/assignment-status`);
                    const data = await response.json();

                    if (data.success) {
                        this.updateAssignmentUI(data);
                    }
                } catch (error) {
                    console.error('Error checking assignment status:', error);
                }
            }

            updateAssignmentUI(assignmentData) {
                const assignBtn = document.getElementById('assignToMeBtn');
                const messageInputArea = document.getElementById('messageInputArea');
                const sendButton = document.getElementById('sendButton');

                if (assignmentData.requires_assignment) {
                    // Conversation is assigned to someone else
                    assignBtn.style.display = 'inline-block';
                    messageInputArea.style.display = 'none';
                    assignBtn.innerHTML = `<i class="mdi mdi-account-plus"></i> Assign to Me`;

                    // Disable send buttons
                    if (sendButton) sendButton.disabled = true;
                } else {
                    // Conversation is assigned to current user or unassigned
                    assignBtn.style.display = 'none';
                    messageInputArea.style.display = 'block';

                    // Enable send buttons
                    if (sendButton) sendButton.disabled = false;
                }
            }

            updateChatHeader(conversation) {
                document.getElementById('contactName').textContent = conversation.contact.name;
                document.getElementById('contactStatus').textContent =
                    'Online'; // presence updates set this in realtime
                const avatarImg = document.getElementById('contactAvatar');
                const avatarPlaceholder = document.getElementById('avatarPlaceholder');
                if (conversation.contact.avatar) {
                    avatarImg.src = conversation.contact.avatar;
                    avatarImg.style.display = 'block';
                    avatarPlaceholder.style.display = 'none';
                } else {
                    avatarImg.style.display = 'none';
                    avatarPlaceholder.style.display = 'flex';
                    avatarPlaceholder.innerHTML = `<i class="mdi mdi-account"></i>`;
                }
            }

            showChatInterface() {
                document.getElementById('chatHeader').style.display = 'flex';
                document.getElementById('messageInputArea').style.display = 'block';
                document.querySelector('.welcome-message')?.classList.add('d-none');
            }

            clearChatInterface() {
                // Hide chat header and message input
                document.getElementById('chatHeader').style.display = 'none';
                document.getElementById('messageInputArea').style.display = 'none';

                // Show welcome message
                document.querySelector('.welcome-message')?.classList.remove('d-none');

                // Clear messages container
                const messagesContainer = document.getElementById('messagesContainer');
                if (messagesContainer) {
                    messagesContainer.innerHTML = '';
                }

                // Clear any active conversation selection in sidebar
                document.querySelectorAll('.conversation-item').forEach(item => {
                    item.classList.remove('active');
                });
            }

            /* ---------- Real-time (Reverb + Echo) ---------- */
            joinGeneralChannels() {
                if (!window.Echo) {
                    console.error('Echo is not available');
                    return;
                }

                console.log('Joining general channels...');

                // Join a general channel to listen for all conversation updates
                this.conversationListChannel = window.Echo.private('conversation-list')
                    .listen('.ConversationUpdated', (e) => {
                        console.log('ConversationUpdated event received:', e);
                        // Update conversation in the sidebar list
                        this.updateConversationInList(e.conversation);
                    })
                    .listen('.ConversationMessageSent', (e) => {
                        console.log('ConversationMessageSent event received:', e);
                        // Update conversation preview and unread count
                        this.updateConversationInList(e.conversation);
                    })
                    .error((error) => {
                        console.error('Error joining conversation-list channel:', error);
                    });
            }

            joinRealtimeChannels(conversationId) {
                if (!window.Echo) {
                    console.error('Echo is not available for conversation channels');
                    return;
                }

                console.log(`Joining realtime channels for conversation ${conversationId}...`);

                // Private channel: new messages, conversation updates
                this.privateChannel = window.Echo.private(`private-conversation.${conversationId}`)
                .listen('.ConversationMessageSent', (e) => {
                    console.log('ConversationMessageSent event received:', e);
                        this.addMessageToUI(e.message);
                        // If someone else sent it and this conv isn't focused, you could badge the sidebar here
                    })
                    .listen('.ConversationUpdated', (e) => {
                        console.log('ConversationUpdated event received for conversation:', e);
                        // Update the time and unread in the sidebar item
                        this.updateConversationListMeta(conversationId, e.conversation);
                    })
                    .error((error) => {
                        console.error(`Error joining private-conversation.${conversationId} channel:`, error);
                    });

                // Presence channel: typing + online
                this.presenceChannel = window.Echo.join(`presence-conversation.${conversationId}`)
                    .here((users) => {
                        console.log('Users currently in presence channel:', users);
                        this.setOnlineStatus(users);
                    })
                    .joining((user) => {
                        console.log('User joining presence channel:', user);
                        this.setOnlineStatusAdd(user);
                    })
                    .leaving((user) => {
                        console.log('User leaving presence channel:', user);
                        this.setOnlineStatusRemove(user);
                    })
                    .listen('.Typing', (e) => {
                        console.log('Typing event received:', e);
                        this.toggleTyping(e);
                    })
                    .error((error) => {
                        console.error(`Error joining presence-conversation.${conversationId} channel:`, error);
                    });
            }

            leaveRealtimeChannels() {
                if (!window.Echo) return;
                if (this.privateChannel) {
                    window.Echo.leave(`private-conversation.${this.activeConversation}`);
                    this.privateChannel = null;
                }
                if (this.presenceChannel) {
                    window.Echo.leave(`presence-conversation.${this.activeConversation}`);
                    this.presenceChannel = null;
                }
                this.hideTyping();
            }

            /* ---------- DOM events ---------- */
            bindDomEvents() {
                // Assign to Me button
                document.getElementById('assignToMeBtn')?.addEventListener('click', () => {
                    this.assignConversationToMe();
                });

                document.addEventListener('click', (e) => {
                    const tab = e.target.closest('.channel-tab');
                    if (tab) this.selectChannel(tab.dataset.channelId);
                    const item = e.target.closest('.conversation-item');
                    if (item) this.selectConversation(item.dataset.conversationId);
                });

                document.getElementById('searchConversations').addEventListener('input', (e) => {
                    this.filterConversations(e.target.value);
                });

                document.getElementById('sendButton').addEventListener('click', () => this.sendMessage());

                const input = document.getElementById('messageInput');
                input.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        this.sendMessage();
                    }
                });
                input.addEventListener('input', () => this.handleTyping(true));
                input.addEventListener('blur', () => this.handleTyping(false));
            }

            /* ---------- Typing (broadcast event version) ---------- */
            handleTyping(typing) {
                if (!this.activeConversation) return;
                if (this.isTyping === typing) return;
                this.isTyping = typing;

                fetch(`/conversations/api/conversation/${this.activeConversation}/typing`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        typing
                    })
                });

                if (typing) {
                    clearTimeout(this.typingTimeout);
                    this.typingTimeout = setTimeout(() => {
                        this.isTyping = false;
                        fetch(`/conversations/api/conversation/${this.activeConversation}/typing`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                                    .content
                            },
                            body: JSON.stringify({
                                typing: false
                            })
                        });
                    }, 1200);
                }
            }

            toggleTyping(e) {
                if (!e.typing) {
                    this.hideTyping();
                    return;
                }
                this.showTyping(`${e.user_name} is typing...`);
                clearTimeout(this.typingTimeout);
                this.typingTimeout = setTimeout(() => this.hideTyping(), 1300);
            }

            showTyping(text) {
                let bar = document.getElementById('typingBar');
                if (!bar) {
                    bar = document.createElement('div');
                    bar.id = 'typingBar';
                    bar.className = 'loading';
                    bar.style.padding = '8px 16px';
                    bar.innerHTML = `<i class="mdi mdi-dots-horizontal"></i> <span id="typingText"></span>`;
                    document.getElementById('messagesContainer').appendChild(bar);
                }
                document.getElementById('typingText').textContent = text;
                bar.style.display = 'flex';
                const mc = document.getElementById('messagesContainer');
                mc.scrollTop = mc.scrollHeight;
            }

            hideTyping() {
                const bar = document.getElementById('typingBar');
                if (bar) bar.style.display = 'none';
            }

            setOnlineStatus(users) {
                document.getElementById('contactStatus').textContent = users.length > 1 ? 'Online' : 'Away';
            }
            setOnlineStatusAdd(_user) {
                document.getElementById('contactStatus').textContent = 'Online';
            }
            setOnlineStatusRemove(_user) {
                // If only me remains, show Away
                // (Echo presence 'here' gives the list initially; for simplicity we show 'Away' on leave)
                document.getElementById('contactStatus').textContent = 'Away';
            }

            /* ---------- Send (kept HTTP, instant UI + real-time to others) ---------- */
            async sendMessage() {
                const input = document.getElementById('messageInput');
                const sendButton = document.getElementById('sendButton');
                const message = input.value.trim();
                if (!message || !this.activeConversation) return;

                sendButton.disabled = true;
                sendButton.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i>';

                try {
                    const res = await fetch(`/conversations/api/conversation/${this.activeConversation}/send`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({
                            content: message,
                            content_type: 'text'
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        input.value = '';
                        // Don't add message to UI immediately - webhook will fire real-time event
                        // Real-time events will handle the message display
                    } else {
                        if (data.requires_assignment) {
                            this.showNotification(data.error, 'warning');
                            // Show assign button if not already visible
                            document.getElementById('assignToMeBtn').style.display = 'inline-block';
                            document.getElementById('messageInputArea').style.display = 'none';
                        } else {
                            this.showTemporaryMessage('Failed to send message.', 'error');
                        }
                    }
                } catch (e) {
                    this.showTemporaryMessage('Error sending message.', 'error');
                } finally {
                    sendButton.disabled = false;
                    sendButton.innerHTML = '<i class="mdi mdi-account"></i>';
                }
            }


            /* ---------- Small helpers (kept) ---------- */
            filterConversations(q) {
                document.querySelectorAll('.conversation-item').forEach(item => {
                    const name = item.querySelector('.conversation-name').textContent.toLowerCase();
                    const preview = item.querySelector('.conversation-preview').textContent.toLowerCase();
                    item.style.display = (name.includes(q.toLowerCase()) || preview.includes(q.toLowerCase())) ?
                        'flex' : 'none';
                });
            }

            getInitials(name) {
                if (!name) return 'U';
                const parts = name.trim().split(/\s+/);
                return (parts[0][0] || 'U') + (parts[1]?.[0] || '');
            }

            formatTime(ts) {
                if (!ts) return '';
                const d = new Date(ts),
                    now = new Date(),
                    diff = now - d;
                if (diff < 60000) return 'now';
                if (diff < 3600000) return Math.floor(diff / 60000) + 'm';
                if (diff < 86400000) return Math.floor(diff / 3600000) + 'h';
                return d.toLocaleDateString();
            }

            addMessageToUI(message) {
                if (!this.activeConversation || this.activeConversation != message.conversation_id) return;
                const container = document.getElementById('messagesContainer');
                const html = `
                <div class="message-item ${message.message_type}">
                    <div class="message-avatar">${this.getInitials(message.sender.name)}</div>
                    <div class="message-content">
                        <div class="message-bubble">${message.content}</div>
                        <div class="message-time">${this.formatTime(message.created_at)}</div>
                    </div>
                </div>`;
                container.insertAdjacentHTML('beforeend', html);
                container.scrollTop = container.scrollHeight;
            }

            async assignConversationToMe() {
                if (!this.activeConversation) return;

                try {
                    const response = await fetch(
                        `/conversations/api/conversation/${this.activeConversation}/assign-to-me`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content')
                            }
                        });

                    const data = await response.json();
                    if (data.success) {
                        // Show success message
                        this.showNotification('Conversation assigned to you successfully!', 'success');

                        // Refresh assignment status
                        await this.checkAssignmentStatus(this.activeConversation);

                        // Reload conversations to update the list
                        await this.loadConversations(this.currentChannel);
                    } else {
                        this.showNotification('Failed to assign conversation: ' + data.error, 'error');
                    }
                } catch (error) {
                    console.error('Error assigning conversation:', error);
                    this.showNotification('Error assigning conversation', 'error');
                }
            }

            showNotification(message, type = 'info') {
                // Simple notification system
                const notification = document.createElement('div');
                notification.className =
                    `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
                notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
                notification.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
                document.body.appendChild(notification);

                // Auto remove after 5 seconds
                setTimeout(() => {
                    notification.remove();
                }, 5000);
            }

            updateConversationInList(conversationData) {
                const conversationId = conversationData.id;
                const item = document.querySelector(`[data-conversation-id="${conversationId}"]`);
                if (!item) return;

                // Update last activity time
                const timeEl = item.querySelector('.conversation-time');
                if (timeEl && conversationData.last_activity) {
                    timeEl.textContent = this.formatTime(conversationData.last_activity);
                }

                // Update unread count
                const unreadEl = item.querySelector('.unread-count');
                if (unreadEl) {
                    if (conversationData.unread_count > 0) {
                        unreadEl.textContent = conversationData.unread_count;
                        unreadEl.style.display = 'inline-block';
                    } else {
                        unreadEl.style.display = 'none';
                    }
                }

                // Update preview
                const previewEl = item.querySelector('.conversation-preview');
                if (previewEl && conversationData.preview) {
                    previewEl.textContent = conversationData.preview;
                }

                // Move to top of list if it's a new message
                if (conversationData.last_activity) {
                    const conversationsContainer = document.getElementById('conversationsContainer');
                    if (conversationsContainer && item.parentNode) {
                        conversationsContainer.insertBefore(item, conversationsContainer.firstChild);
                    }
                }
            }

            updateConversationListMeta(conversationId, payload) {
                const item = document.querySelector(`[data-conversation-id="${conversationId}"]`);
                if (!item || !payload) return;

                // Update time
                const timeEl = item.querySelector('.conversation-time');
                if (timeEl && payload.last_activity) timeEl.textContent = this.formatTime(payload.last_activity);

                // Update preview
                const previewEl = item.querySelector('.conversation-preview');
                if (previewEl && payload.preview) {
                    previewEl.textContent = payload.preview;
                }

                // Update unread count
                if (typeof payload.unread_count !== 'undefined') {
                    let badge = item.querySelector('.unread-count');
                    if (payload.unread_count > 0) {
                        if (!badge) {
                            badge = document.createElement('span');
                            badge.className = 'unread-count';
                            item.querySelector('.conversation-status').appendChild(badge);
                        }
                        badge.textContent = payload.unread_count;
                    } else if (badge) {
                        badge.remove();
                    }
                }
            }

            async markConversationAsRead(conversationId) {
                try {
                    const res = await fetch(`/conversations/api/conversation/${conversationId}/mark-read`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        }
                    });
                    const data = await res.json();
                    if (data.success) {
                        const item = document.querySelector(`[data-conversation-id="${conversationId}"]`);
                        item?.querySelector('.unread-count')?.remove();
                        const conv = this.conversations.find(c => c.id == conversationId);
                        if (conv) conv.unread_count = 0;
                    }
                } catch (e) {
                    /* non-blocking */
                }
            }

            showTemporaryMessage(message, type = 'success') {
                const existing = document.querySelector('.temporary-message');
                if (existing) existing.remove();
                const el = document.createElement('div');
                el.className =
                    `temporary-message alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
                el.style.cssText = `position: fixed; top: 20px; right: 20px; z-index: 9999; min-width: 300px;`;
                el.innerHTML = `<i class="mdi mdi-${type === 'success' ? 'check-circle' : 'alert-circle'} me-2"></i>${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
                document.body.appendChild(el);
                setTimeout(() => el.remove(), 3000);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            window.conversationChat = new ConversationChat();
        });

        // Sync Channels and Conversations function
        function syncChannelsAndConversations() {
            const btn = event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Syncing...';
            btn.disabled = true;

            fetch('{{ route('conversations.sync') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                    },
                })
                .then(response => response.json())
                .then(data => {
                    if (data.message) {
                        alert(
                            `Sync completed!\nImported: ${data.imported}\nUpdated: ${data.updated}\nTotal: ${data.total}`
                        );
                        // Reload the page to show the new channels and conversations
                        setTimeout(() => window.location.reload(), 2000);
                    } else {
                        alert('Sync failed: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Sync error:', error);
                    alert('Sync failed. Check console for details.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }

        // Sync Conversations function (for sidebar button)
        function syncConversations() {
            const btn = event.target;
            const originalText = btn.innerHTML;

            btn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i>';
            btn.disabled = true;

            fetch('{{ route('conversations.sync') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                    },
                })
                .then(response => response.json())
                .then(data => {
                    if (data.message) {
                        // Show success message
                        const chatApp = window.conversationChat;
                        if (chatApp) {
                            chatApp.showTemporaryMessage(
                                `Sync completed! Imported: ${data.imported}, Updated: ${data.updated}`, 'success');
                            // Refresh channels and conversations
                            chatApp.loadChannels();
                        } else {
                            alert(
                                `Sync completed!\nImported: ${data.imported}\nUpdated: ${data.updated}\nTotal: ${data.total}`
                            );
                            window.location.reload();
                        }
                    } else {
                        alert('Sync failed: ' + (data.error || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Sync error:', error);
                    alert('Sync failed. Check console for details.');
                })
                .finally(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        }
    </script>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            if ($(window).width() < 768) {
                $('.chat-messages-area').addClass('d-none');
            }else{
                $('.chat-messages-area').removeClass('d-none');
            }
            $('.back-btn').on('click', function() {
                if ($(window).width() < 768) {
                    $('#conversationsList').removeClass('d-none');
                    $('.chat-messages-area').addClass('d-none');
                }else{
                    $('#conversationsList').removeClass('d-none');
                    $('.chat-messages-area').removeClass('d-none');
                }
            });


        });
    </script>
@endpush
