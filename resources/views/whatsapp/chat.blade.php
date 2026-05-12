@extends('layouts.master')

@section('title', 'WhatsApp Direct - Evolution API')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-body p-0">
                <div id="whatsapp-chat-container" style="height: calc(100vh - 150px); display: flex;">
                    <!-- Conversations List -->
                    <div class="conversations-sidebar" style="width: 350px; border-right: 1px solid #e0e0e0; display: flex; flex-direction: column;">
                        <!-- Header -->
                        <div class="conversations-header" style="padding: 15px; border-bottom: 1px solid #e0e0e0; background: #f8f9fa;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">
                                    <i class="mdi mdi-whatsapp text-success"></i>
                                    WhatsApp Direct
                                </h5>
                                <button id="refreshBtn" class="btn btn-sm btn-outline-primary" title="Refresh">
                                    <i class="mdi mdi-refresh"></i>
                                </button>
                            </div>
                            
                            <!-- Search -->
                            <div class="input-group input-group-sm">
                                <input type="text" id="searchConversations" class="form-control" placeholder="Search conversations...">
                                <span class="input-group-text">
                                    <i class="mdi mdi-magnify"></i>
                                </span>
                            </div>

                            <!-- Filters -->
                            <div class="mt-2">
                                <select id="statusFilter" class="form-select form-select-sm">
                                    <option value="all">All Status</option>
                                    <option value="open" selected>Open</option>
                                    <option value="closed">Closed</option>
                                </select>
                            </div>

                            <!-- Instance Status -->
                            <div id="instanceStatus" class="mt-2 p-2 rounded" style="background: #fff3cd; font-size: 12px;">
                                <i class="mdi mdi-loading mdi-spin"></i> Checking connection...
                            </div>
                        </div>

                        <!-- Conversations List -->
                        <div id="conversationsList" class="flex-grow-1" style="overflow-y: auto;">
                            <div class="text-center p-4">
                                <i class="mdi mdi-loading mdi-spin" style="font-size: 32px;"></i>
                                <p class="mt-2">Loading conversations...</p>
                            </div>
                        </div>
                    </div>

                    <!-- Chat Area -->
                    <div class="chat-area" style="flex: 1; display: flex; flex-direction: column;">
                        <!-- Chat Header -->
                        <div id="chatHeader" class="chat-header" style="padding: 15px; border-bottom: 1px solid #e0e0e0; background: #f8f9fa; display: none;">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle me-3" style="width: 40px; height: 40px; border-radius: 50%; background: #25d366; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                        <span id="contactInitial">?</span>
                                    </div>
                                    <div>
                                        <h6 class="mb-0" id="contactName">Select a conversation</h6>
                                        <small class="text-muted" id="contactPhone"></small>
                                    </div>
                                </div>
                                <div>
                                    <button id="closeConversationBtn" class="btn btn-sm btn-outline-danger" title="Close Conversation">
                                        <i class="mdi mdi-close-circle"></i> Close
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Messages Area -->
                        <div id="messagesArea" class="messages-area flex-grow-1 p-3" style="overflow-y: auto; background: #e5ddd5;">
                            <div class="text-center p-5">
                                <i class="mdi mdi-message-text-outline" style="font-size: 64px; color: #ccc;"></i>
                                <h5 class="mt-3 text-muted">Select a conversation to start messaging</h5>
                            </div>
                        </div>

                        <!-- Message Input -->
                        <div id="messageInput" class="message-input" style="padding: 15px; border-top: 1px solid #e0e0e0; background: #f8f9fa; display: none;">
                            <div class="d-flex gap-2">
                                <button id="attachBtn" class="btn btn-outline-secondary" title="Attach Media">
                                    <i class="mdi mdi-paperclip"></i>
                                </button>
                                <input type="file" id="mediaFileInput" class="d-none" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx">
                                <input type="text" id="messageText" class="form-control" placeholder="Type a message..." />
                                <button id="sendBtn" class="btn btn-success">
                                    <i class="mdi mdi-send"></i> Send
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Conversation Item Styles */
    .conversation-item {
        padding: 12px 15px;
        border-bottom: 1px solid #f0f0f0;
        cursor: pointer;
        transition: background 0.2s;
    }

    .conversation-item:hover {
        background: #f5f5f5;
    }

    .conversation-item.active {
        background: #e8f5e9;
        border-left: 3px solid #25d366;
    }

    .conversation-item .unread-badge {
        background: #25d366;
        color: white;
        border-radius: 10px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: bold;
    }

    /* Message Bubble Styles */
    .message-bubble {
        max-width: 70%;
        margin-bottom: 10px;
        padding: 8px 12px;
        border-radius: 8px;
        word-wrap: break-word;
        position: relative;
    }

    .message-bubble.from-me {
        background: #dcf8c6;
        margin-left: auto;
        border-bottom-right-radius: 2px;
    }

    .message-bubble.from-them {
        background: white;
        margin-right: auto;
        border-bottom-left-radius: 2px;
    }

    .message-time {
        font-size: 10px;
        color: #667781;
        margin-top: 4px;
        text-align: right;
    }

    .message-status {
        display: inline-block;
        margin-left: 4px;
    }

    /* Media Message Styles */
    .media-message {
        max-width: 300px;
    }

    .media-message img,
    .media-message video {
        max-width: 100%;
        border-radius: 8px;
    }

    /* Scrollbar Styles */
    #conversationsList::-webkit-scrollbar,
    #messagesArea::-webkit-scrollbar {
        width: 6px;
    }

    #conversationsList::-webkit-scrollbar-thumb,
    #messagesArea::-webkit-scrollbar-thumb {
        background: #ccc;
        border-radius: 3px;
    }

    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #999;
    }

    .empty-state i {
        font-size: 48px;
        margin-bottom: 15px;
    }
</style>
@endpush

@push('scripts')
<script>
    const WhatsAppChat = {
        conversations: [],
        currentConversation: null,
        messages: [],
        refreshInterval: null,

        init() {
            console.log('🚀 Initializing WhatsApp Direct Chat...');
            this.setupEventListeners();
            this.loadConversations();
            this.checkInstanceStatus();
            this.startAutoRefresh();
        },

        setupEventListeners() {
            // Refresh button
            document.getElementById('refreshBtn').addEventListener('click', () => {
                this.loadConversations();
            });

            // Search
            document.getElementById('searchConversations').addEventListener('input', (e) => {
                this.filterConversations(e.target.value);
            });

            // Status filter
            document.getElementById('statusFilter').addEventListener('change', () => {
                this.loadConversations();
            });

            // Send message
            document.getElementById('sendBtn').addEventListener('click', () => {
                this.sendMessage();
            });

            // Enter key to send
            document.getElementById('messageText').addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.sendMessage();
                }
            });

            // Close conversation
            document.getElementById('closeConversationBtn').addEventListener('click', () => {
                this.closeConversation();
            });

            const mediaInput = document.getElementById('mediaFileInput');
            document.getElementById('attachBtn').addEventListener('click', () => {
                if (!this.currentConversation) {
                    this.showError('Select a conversation first');
                    return;
                }
                mediaInput.click();
            });

            mediaInput.addEventListener('change', (event) => {
                if (event.target.files?.length) {
                    this.sendMediaFile(event.target.files[0]);
                    event.target.value = '';
                }
            });
        },

        async loadConversations() {
            try {
                const status = document.getElementById('statusFilter').value;
                const response = await fetch(`/whatsapp/api/conversations?status=${status}`, {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await response.json();
                
                this.conversations = data.data || [];
                this.renderConversations();
                
                console.log(`✅ Loaded ${this.conversations.length} conversations`);
            } catch (error) {
                console.error('❌ Error loading conversations:', error);
                this.showError('Failed to load conversations');
            }
        },

        renderConversations() {
            const container = document.getElementById('conversationsList');
            
            if (this.conversations.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <i class="mdi mdi-message-text-outline"></i>
                        <p>No conversations yet</p>
                        <small>Messages will appear here when you receive them</small>
                    </div>
                `;
                return;
            }

            container.innerHTML = this.conversations.map(conv => {
                const lastMessage = conv.latest_message?.message_content || 'No messages yet';
                const instanceName = conv.instance_name || conv.instanceName || 'Default Instance';
                const time = conv.last_message_at ? new Date(conv.last_message_at).toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit'
                }) : '';
                const unreadCount = conv.unread_count || 0;
                const initial = (conv.contact_name || conv.phone_number).charAt(0).toUpperCase();
                const isActive = this.currentConversation?.id === conv.id;

                return `
                    <div class="conversation-item ${isActive ? 'active' : ''}" data-id="${conv.id}">
                        <div class="d-flex">
                            <div class="avatar-circle me-2" style="width: 48px; height: 48px; border-radius: 50%; background: #25d366; color: white; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px;">
                                ${initial}
                            </div>
                            <div class="flex-grow-1" style="min-width: 0;">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-0" style="font-size: 14px; font-weight: 600;">${conv.contact_name || conv.phone_number}</h6>
                                        <small class="text-muted" style="font-size: 11px;">${instanceName}</small>
                                    </div>
                                    <small class="text-muted" style="font-size: 11px;">${time}</small>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-1">
                                    <p class="mb-0 text-muted" style="font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${lastMessage}</p>
                                    ${unreadCount > 0 ? `<span class="unread-badge">${unreadCount}</span>` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            // Add click listeners
            container.querySelectorAll('.conversation-item').forEach(item => {
                item.addEventListener('click', () => {
                    const id = item.dataset.id;
                    this.selectConversation(id);
                });
            });
        },

        async selectConversation(id) {
            try {
                const response = await fetch(`/whatsapp/api/conversations/${id}`, {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const conversation = await response.json();
                
                this.currentConversation = conversation;
                this.messages = conversation.messages || [];
                
                this.renderChatHeader();
                this.renderMessages();
                this.renderConversations(); // Re-render to update active state
                
                console.log(`✅ Selected conversation: ${conversation.contact_name || conversation.phone_number}`);
            } catch (error) {
                console.error('❌ Error loading conversation:', error);
                this.showError('Failed to load conversation');
            }
        },

        renderChatHeader() {
            const header = document.getElementById('chatHeader');
            const messageInput = document.getElementById('messageInput');
            
            if (!this.currentConversation) {
                header.style.display = 'none';
                messageInput.style.display = 'none';
                return;
            }

            header.style.display = 'block';
            messageInput.style.display = 'block';

            const initial = (this.currentConversation.contact_name || this.currentConversation.phone_number).charAt(0).toUpperCase();
            document.getElementById('contactInitial').textContent = initial;
            document.getElementById('contactName').textContent = this.currentConversation.contact_name || 'Unknown';
            const instance = this.currentConversation.instance_name || 'Default Instance';
            document.getElementById('contactPhone').textContent = `${this.currentConversation.formatted_phone || this.currentConversation.phone_number} • ${instance}`;
        },

        renderMessages() {
            const container = document.getElementById('messagesArea');
            
            if (this.messages.length === 0) {
                container.innerHTML = `
                    <div class="text-center p-4">
                        <i class="mdi mdi-message-text-outline" style="font-size: 48px; color: #ccc;"></i>
                        <p class="mt-2 text-muted">No messages yet</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = this.messages.map(msg => {
                const time = new Date(msg.created_at).toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                const statusIcon = this.getStatusIcon(msg.status);
                const bubbleClass = msg.from_me ? 'from-me' : 'from-them';

                let content = msg.message_content;
                
                // Handle media messages
                if (msg.media_url) {
                    if (msg.message_type === 'image') {
                        content = `<div class="media-message"><img src="${msg.media_url}" alt="Image" /></div>${content ? '<p class="mt-2">' + content + '</p>' : ''}`;
                    } else if (msg.message_type === 'video') {
                        const isMov = msg.media_url.toLowerCase().endsWith('.mov');
                        content = `<div class="media-message">
                            <video controls playsinline style="max-width: 100%; border-radius: 8px;">
                                <source src="${msg.media_url}" type="video/mp4">
                                ${isMov ? `<source src="${msg.media_url}" type="video/quicktime">` : ''}
                                Your browser does not support the video tag.
                            </video>
                        </div>${content ? '<p class="mt-2">' + content + '</p>' : ''}`;
                    } else if (msg.message_type === 'document') {
                        content = `<div><i class="mdi mdi-file-document"></i> ${msg.media_filename || 'Document'}</div>`;
                    } else if (msg.message_type === 'audio') {
                        content = `<div><audio src="${msg.media_url}" controls></audio></div>`;
                    }
                }

                return `
                    <div class="d-flex ${msg.from_me ? 'justify-content-end' : 'justify-content-start'}">
                        <div class="message-bubble ${bubbleClass}">
                            <div>${content}</div>
                            <div class="message-time">
                                ${time}
                                ${msg.from_me ? `<span class="message-status">${statusIcon}</span>` : ''}
                            </div>
                        </div>
                    </div>
                `;
            }).join('');

            // Scroll to bottom
            container.scrollTop = container.scrollHeight;
        },

        getStatusIcon(status) {
            const icons = {
                'sent': '<i class="mdi mdi-check text-muted"></i>',
                'delivered': '<i class="mdi mdi-check-all text-muted"></i>',
                'read': '<i class="mdi mdi-check-all text-primary"></i>',
                'failed': '<i class="mdi mdi-alert-circle text-danger"></i>',
            };
            return icons[status] || '<i class="mdi mdi-clock-outline text-muted"></i>';
        },

        async sendMessage() {
            const input = document.getElementById('messageText');
            const message = input.value.trim();

            if (!message || !this.currentConversation) {
                return;
            }

            try {
                const response = await fetch(`/whatsapp/api/conversations/${this.currentConversation.id}/send`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ message })
                });

                const data = await response.json();

                if (data.status === 'success') {
                    input.value = '';
                    this.messages.push(data.message);
                    this.renderMessages();
                    this.loadConversations(); // Refresh list
                    console.log('✅ Message sent successfully');
                } else {
                    this.showError('Failed to send message');
                }
            } catch (error) {
                console.error('❌ Error sending message:', error);
                this.showError('Failed to send message');
            }
        },

        async sendMediaFile(file) {
            if (!file || !this.currentConversation) {
                this.showError('Select a conversation first');
                return;
            }

            const formData = new FormData();
            formData.append('media_file', file);
            formData.append('media_type', this.detectMediaType(file.type));
            const caption = document.getElementById('messageText').value.trim();
            if (caption) {
                formData.append('caption', caption);
            }

            try {
                const response = await fetch(`/whatsapp/api/conversations/${this.currentConversation.id}/send-media`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });

                const data = await response.json();

                if (data.status === 'success') {
                    document.getElementById('messageText').value = '';
                    this.messages.push(data.message);
                    this.renderMessages();
                    this.loadConversations();
                    console.log('✅ Media sent successfully');
                } else {
                    this.showError(data.message || 'Failed to send media');
                }
            } catch (error) {
                console.error('❌ Error sending media:', error);
                this.showError('Failed to send media');
            }
        },

        detectMediaType(mime) {
            if (!mime) return 'document';
            if (mime.startsWith('image/')) return 'image';
            if (mime.startsWith('video/')) return 'video';
            if (mime.startsWith('audio/')) return 'audio';
            return 'document';
        },

        async closeConversation() {
            if (!this.currentConversation) return;

            if (!confirm('Are you sure you want to close this conversation?')) {
                return;
            }

            try {
                const response = await fetch(`/whatsapp/api/conversations/${this.currentConversation.id}/status`, {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ status: 'closed' })
                });

                const data = await response.json();

                if (data.status === 'success') {
                    this.currentConversation = null;
                    this.messages = [];
                    this.renderChatHeader();
                    this.renderMessages();
                    this.loadConversations();
                    console.log('✅ Conversation closed');
                }
            } catch (error) {
                console.error('❌ Error closing conversation:', error);
                this.showError('Failed to close conversation');
            }
        },

        async checkInstanceStatus() {
            try {
                const response = await fetch('/whatsapp/api/instance/status', {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await response.json();
                
                console.log('📡 Instance Status Response:', data);
                
                const statusDiv = document.getElementById('instanceStatus');
                
                // Check the correct path: data.data.instance.state
                if (data.data && data.data.instance && data.data.instance.state === 'open') {
                    statusDiv.innerHTML = '<i class="mdi mdi-check-circle text-success"></i> Connected';
                    statusDiv.style.background = '#d4edda';
                    console.log('✅ WhatsApp Instance Connected');
                } else {
                    statusDiv.innerHTML = '<i class="mdi mdi-alert-circle text-warning"></i> Disconnected';
                    statusDiv.style.background = '#fff3cd';
                    console.log('⚠️ WhatsApp Instance Disconnected');
                }
            } catch (error) {
                console.error('❌ Error checking instance status:', error);
                const statusDiv = document.getElementById('instanceStatus');
                statusDiv.innerHTML = '<i class="mdi mdi-close-circle text-danger"></i> Connection Error';
                statusDiv.style.background = '#f8d7da';
            }
        },

        filterConversations(searchTerm) {
            const items = document.querySelectorAll('.conversation-item');
            const term = searchTerm.toLowerCase();

            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(term) ? 'block' : 'none';
            });
        },

        startAutoRefresh() {
            // Refresh conversations every 10 seconds
            this.refreshInterval = setInterval(() => {
                this.loadConversations();
                
                // Refresh current conversation if selected
                if (this.currentConversation) {
                    this.selectConversation(this.currentConversation.id);
                }
            }, 10000);
        },

        showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: message,
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000
            });
        }
    };

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', () => {
        WhatsAppChat.init();
    });
</script>
@endpush
@endsection

