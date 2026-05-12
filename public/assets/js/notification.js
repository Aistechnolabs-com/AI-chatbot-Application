document.addEventListener('DOMContentLoaded', function () {
    const notificationBell = {
        badge: document.getElementById('notificationBadge'),
        list: document.getElementById('notificationsList'),
        loading: document.getElementById('notificationLoading'),
        empty: document.getElementById('notificationsEmpty'),
        markAllBtn: document.getElementById('markAllAsReadBtn'),
        dropdown: document.getElementById('notificationDropdown'),

        init() {
            if (!this.badge || !this.list || !this.dropdown) {
                console.warn('Notification elements not found, skipping bell initialization');
                return;
            }
            this.loadUnreadCount();
            this.setupEventListeners();
            this.setupRealtimeUpdates();
        },


        async loadUnreadCount() {
            try {
                const response = await fetch('/notifications/api/unread-count');
                const data = await response.json();

                if (data.success) {
                    this.updateBadge(data.count, data.display);
                }
            } catch (error) {
                console.error('Error loading unread count:', error);
            }
        },

        async loadLatestNotifications() {
            this.loading.style.display = 'block';
            this.list.innerHTML = '';
            this.empty.style.display = 'none';

            try {
                const response = await fetch('/notifications/api/latest');
                const data = await response.json();

                if (data.success) {
                    this.renderNotifications(data.notifications);
                    this.updateBadge(data.unread_count, data.display_count);
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
                this.list.innerHTML = '<div class="text-center p-3 text-danger">Failed to load notifications</div>';
            } finally {
                this.loading.style.display = 'none';
            }
        },

        renderNotifications(notifications) {
            if (notifications.length === 0) {
                this.empty.style.display = 'block';
                return;
            }

            // Debug: Log channel types
            console.log('📢 Notification channel types:', notifications.map(n => ({
                title: n.title,
                channel_name: n.channel.name,
                channel_type: n.channel.type,
                channel_type_lowercase: (n.channel.type || 'default').toLowerCase()
            })));

            // Clear the list
            this.list.innerHTML = '';

            // Create notification elements
            notifications.forEach(notif => {
                const notifElement = this.createNotificationElement(notif);
                this.list.appendChild(notifElement);
            });
        },

        createNotificationElement(notif) {
            // Normalize channel type to lowercase for consistent matching
            const channelType = (notif.channel.type || 'default').toLowerCase();
            const iconClass = this.getChannelIconClass(channelType);
            const unreadClass = notif.is_read ? '' : 'unread';
            const isGroupChat = notif.is_group_chat || false;
            const groupName = notif.group_name || null;

            // Create main link element
            const link = document.createElement('a');
            link.href = '#';
            link.className = `notification-item ${unreadClass}`;
            link.dataset.notificationId = notif.id;
            link.dataset.conversationId = notif.conversation_id;

            // Create container div
            const container = document.createElement('div');
            container.className = 'd-flex align-items-start gap-3';

            // Create icon div
            const iconDiv = document.createElement('div');
            iconDiv.className = `notification-icon ${iconClass}`;

            // Create icon element using DOM
            const icon = document.createElement('i');
            const iconClasses = this.getChannelIconClass2(channelType);
            icon.className = iconClasses;
            iconDiv.appendChild(icon);

            // Create content div
            const contentDiv = document.createElement('div');
            contentDiv.className = 'notification-content';

            // Title — for group chats show sender name (the title is the sender)
            const titleDiv = document.createElement('div');
            titleDiv.className = 'notification-title';
            titleDiv.textContent = notif.title;

            contentDiv.appendChild(titleDiv);

            // For group chats, show the group name as a subtitle line
            if (isGroupChat && groupName) {
                const groupDiv = document.createElement('div');
                groupDiv.className = 'notification-group-name';
                groupDiv.style.cssText = 'font-size: 0.75rem; color: #6c757d; margin-bottom: 2px;';
                groupDiv.textContent = '👥 ' + groupName;
                contentDiv.appendChild(groupDiv);
            }

            // Text
            const textDiv = document.createElement('div');
            textDiv.className = 'notification-text';
            textDiv.innerHTML = parseFormattedText(notif.content || 'New message');

            // Meta
            const metaDiv = document.createElement('div');
            metaDiv.className = 'notification-meta';

            const channelBadge = document.createElement('span');
            channelBadge.className = 'notification-channel-badge';
            channelBadge.style.backgroundColor = `${this.getChannelColor(channelType)}20`;
            channelBadge.style.color = this.getChannelColor(channelType);
            channelBadge.textContent = notif.channel.name;

            const timeSpan = document.createElement('span');
            timeSpan.textContent = notif.time_ago;

            metaDiv.appendChild(channelBadge);
            metaDiv.appendChild(timeSpan);

            contentDiv.appendChild(textDiv);
            contentDiv.appendChild(metaDiv);

            // Assemble
            container.appendChild(iconDiv);
            container.appendChild(contentDiv);

            // Add unread indicator if needed
            if (!notif.is_read) {
                const unreadIndicator = document.createElement('div');
                unreadIndicator.className = 'unread-indicator';
                container.appendChild(unreadIndicator);
            }

            link.appendChild(container);

            // Add click handler
            link.addEventListener('click', (e) => {
                e.preventDefault();
                this.markAsReadAndNavigate(notif.id, notif.conversation_id);
            });

            return link;
        },

        getChannelIconClass2(type) {
            // Using Font Awesome icons for better compatibility
            const iconClasses = {
                'whatsapp': 'fa fa-whatsapp',
                'telegram': 'fa fa-telegram',
                'email': 'fa fa-envelope',
                'sms': 'fa fa-comment',
                'facebook': 'fa fa-facebook',
                'instagram': 'fa fa-instagram',
                'twitter': 'fa fa-twitter',
                'line': 'fa fa-comment-o',
                'wechat': 'fa fa-wechat',
                'viber': 'fa fa-phone',
                'slack': 'fa fa-slack',
                'discord': 'fa fa-gamepad',
            };
            return iconClasses[type] || 'fa fa-comment-o';
        },

        getChannelIcon(type) {
            // Using Font Awesome icons for better compatibility
            const icons = {
                'whatsapp': '<i class="fa fa-whatsapp"></i>',
                'telegram': '<i class="fa fa-telegram"></i>',
                'email': '<i class="fa fa-envelope"></i>',
                'sms': '<i class="fa fa-comment"></i>',
                'facebook': '<i class="fa fa-facebook"></i>',
                'instagram': '<i class="fa fa-instagram"></i>',
                'twitter': '<i class="fa fa-twitter"></i>',
                'line': '<i class="fa fa-comment-o"></i>',
                'wechat': '<i class="fa fa-wechat"></i>',
                'viber': '<i class="fa fa-phone"></i>',
                'slack': '<i class="fa fa-slack"></i>',
                'discord': '<i class="fa fa-gamepad"></i>',
            };
            const icon = icons[type] || '<i class="fa fa-comment-o"></i>';
            console.log(`🎨 getChannelIcon(${type}) returning:`, icon);
            return icon;
        },

        getChannelIconClass(type) {
            return type || 'default';
        },

        getChannelColor(type) {
            const colors = {
                'whatsapp': '#25D366',
                'telegram': '#0088cc',
                'email': '#EA4335',
                'sms': '#9C27B0',
                'facebook': '#0084FF',
                'instagram': '#E4405F',
                'twitter': '#000000',
                'line': '#00B900',
                'wechat': '#09B83E',
                'viber': '#665CAC',
                'slack': '#4A154B',
                'discord': '#5865F2',
            };
            return colors[type] || '#6c757d';
        },

        updateBadge(count, display) {
            if (!this.badge) return;
            if (count > 0) {
                this.badge.textContent = display;
                this.badge.style.display = 'flex';
            } else {
                this.badge.style.display = 'none';
            }
        },

        async markAsReadAndNavigate(notificationId, conversationId) {
            try {
                // Mark as read
                const response = await fetch(`/notifications/api/${notificationId}/mark-as-read`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();

                if (data.success) {
                    this.updateBadge(data.unread_count, data.display_count);
                }

                // Navigate to conversation
                window.location.href = `/conversations/chat?conversation=${conversationId}`;
            } catch (error) {
                console.error('Error marking notification as read:', error);
                // Navigate anyway
                window.location.href = `/conversations/chat?conversation=${conversationId}`;
            }
        },

        async markAllAsRead() {
            // Show confirmation dialog first
            if (typeof Swal === 'undefined') {
                if (!confirm('Are you sure you want to mark all notifications as read?')) {
                    return;
                }
            } else {
                const result = await Swal.fire({
                    title: 'Confirm Action',
                    text: 'Are you sure you want to mark all notifications as read?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, mark all as read',
                    cancelButtonText: 'Cancel'
                });

                // If user clicked cancel, return
                if (!result.isConfirmed) {
                    return;
                }
            }

            try {
                const response = await fetch('/notifications/api/mark-all-as-read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();

                if (data.success) {
                    // Show success message
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: `${data.marked_count || 'All'} notifications marked as read`,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }

                    this.updateBadge(0, 0);
                    this.loadLatestNotifications();
                }
            } catch (error) {
                console.error('Error marking all as read:', error);

                // Show error message
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to mark notifications as read. Please try again.',
                    });
                }
            }
        },

        setupEventListeners() {
            // Load notifications when dropdown is opened
            if (this.dropdown) {
                this.dropdown.addEventListener('click', () => {
                    this.loadLatestNotifications();
                });
            }

            // Mark all as read button
            if (this.markAllBtn) {
                this.markAllBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    this.markAllAsRead();
                });
            }
        },

        async setupRealtimeUpdates() {
            if (!window.Echo) {
                return;
            }

            if (!window.currentUser || !window.currentUser.id) {
                try {
                    const response = await fetch('/api/user');
                    window.currentUser = await response.json();
                } catch (error) {
                    console.error('Error loading current user for notifications:', error);
                    return;
                }
            }

            if (!window.currentUser || !window.currentUser.id) {
                return;
            }

            window.Echo.private('notifications.' + window.currentUser.id)
                .listen('.NewMessageNotification', (data) => {
                    this.loadUnreadCount();

                    const dropdownMenu = document.querySelector('#notificationDropdown + .dropdown-menu');
                    if (dropdownMenu && dropdownMenu.classList.contains('show')) {
                        this.loadLatestNotifications();
                    }
                });
        },

        escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    };

    // Initialize
    notificationBell.init();
});

