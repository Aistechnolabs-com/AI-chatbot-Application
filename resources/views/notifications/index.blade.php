@extends('layouts.master')

@section('title', 'Notifications')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title">
            <span class="page-title-icon bg-gradient-primary text-white me-2">
                <i class="mdi mdi-bell"></i>
            </span> Notifications
        </h3>

    </div>

    <div class="row">
        <div class="col-lg-12 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('notifications.index') }}" id="notificationFiltersForm">
                    <div class="row mb-4 g-3">
                        <div class="col-md-3">
                            <label class="form-label">Filter by Status</label>
                            <select class="form-select" id="statusFilter" name="filter">
                                <option value="all" {{ ($filter ?? 'all') === 'all' ? 'selected' : '' }}>All Notifications</option>
                                <option value="unread" {{ ($filter ?? 'all') === 'unread' ? 'selected' : '' }}>Unread Only</option>
                                <option value="read" {{ ($filter ?? 'all') === 'read' ? 'selected' : '' }}>Read Only</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Filter by Channel</label>
                            <select class="form-select" id="channelFilter" name="channel_id">
                                <option value="">All Channels</option>
                                @foreach($channels as $channel)
                                    <option value="{{ $channel->id }}" {{ (string)($channelId ?? '') === (string)$channel->id ? 'selected' : '' }}>
                                        {{ $channel->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="mdi mdi-magnify"></i> Search
                            </button>
                        </div>
                        <div class="col-md-4 d-flex align-items-end justify-content-end">
                            <button class="btn btn-sm btn-success" id="notificationsPageMarkAllAsReadBtn" type="button">
                                <i class="mdi mdi-check-all"></i> Mark All as Read
                            </button>
                        </div>
                    </div>
                    </form>

                    @if($notifications->count() > 0)
                        @foreach($notifications as $notification)
                            @php
                                $channelType = $notification->channel?->type ?? 'default';
                                $channelName = $notification->channel?->name ?? 'Unknown Channel';
                                $conversationName = $notification->conversation?->contact_display_name
                                    ?? data_get($notification->data, 'conversation_name', 'Unknown');
                                $channelColors = [
                                    'whatsapp' => '#25D366',
                                    'telegram' => '#0088cc',
                                    'email' => '#EA4335',
                                ];
                                $channelColor = $channelColors[$channelType] ?? '#6c757d';
                            @endphp

                            <div class="notification-card {{ $notification->is_read ? 'read' : 'unread' }}"
                                data-notification-id="{{ $notification->id }}"
                                data-conversation-id="{{ $notification->conversation_id }}">
                                <div class="notification-header">
                                    <div class="notification-icon {{ $channelType }}">
                                        @switch($channelType)
                                            @case('whatsapp')
                                                <i class="fa fa-whatsapp"></i>
                                                @break
                                            @case('telegram')
                                                <i class="fa fa-telegram"></i>
                                                @break
                                            @case('email')
                                                <i class="fa fa-envelope"></i>
                                                @break
                                            @default
                                                <i class="fa fa-comment-o"></i>
                                        @endswitch
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="notification-title">{{ $notification->title }}</div>
                                            @if(!$notification->is_read)
                                                <span class="unread-badge">NEW</span>
                                            @endif
                                        </div>
                                        <div class="notification-content">{{ $notification->content ?? 'New message' }}</div>
                                        <div class="notification-meta flex-wrap flex-sm-nowrap">
                                            <span class="notification-channel-badge" style="background-color: {{ $channelColor }}20; color: {{ $channelColor }};">
                                                <i class="mdi mdi-tag"></i> {{ $channelName }}
                                            </span>
                                            <span title="{{ $conversationName }}">
                                                <i class="mdi mdi-account-outline"></i> {{ \Illuminate\Support\Str::limit($conversationName, 26) }}
                                            </span>
                                            <span><i class="mdi mdi-clock-outline"></i> {{ $notification->created_at->diffForHumans() }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="mt-4 paginationList">
                            {{ $notifications->withQueryString()->links('pagination::bootstrap-5') }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="mdi mdi-bell-off-outline" style="font-size: 4rem; color: #ccc;"></i>
                            <h5 class="text-muted mt-3">No notifications found</h5>
                            <p class="text-muted">You're all caught up!</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .notification-card {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 12px;
        cursor: pointer;
        transition: all 0.2s;
        background-color: white;
    }

    .notification-card:hover {
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        transform: translateY(-1px);
    }

    .notification-card.unread {
        background-color: #f0f7ff;
        border-left: 4px solid #007bff;
    }

    .notification-card.read {
        opacity: 0.85;
    }

    .notification-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 8px;
    }

    .notification-icon {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }

    .notification-icon.whatsapp {
        background-color: #25D366;
        color: white;
    }

    .notification-icon.telegram {
        background-color: #0088cc;
        color: white;
    }

    .notification-icon.email {
        background-color: #EA4335;
        color: white;
    }

    .notification-icon.default {
        background-color: #6c757d;
        color: white;
    }

    .notification-title {
        font-weight: 600;
        font-size: 1rem;
        color: #333;
        margin-bottom: 4px;
    }

    .notification-content {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 8px;
    }

    .notification-meta {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.85rem;
        color: #999;
    }

    .notification-channel-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .unread-badge {
        background-color: #007bff;
        color: white;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .pagination .page-item.active .page-link {
        background-color: #007bff;
        border-color: #007bff;
    }


</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Notifications page JavaScript loaded!');
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    const notificationsPage = {
        init() {
            console.log('🎯 Initializing notifications page...');
            this.setupEventListeners();
            // this.loadNotifications(); // Disable broken AJAX load
        },

        setupEventListeners() {
            console.log('🔧 Setting up event listeners...');

            // Status filter
            document.getElementById('statusFilter').addEventListener('change', (e) => {
                document.getElementById('notificationFiltersForm').submit();
            });

            // Channel filter
            document.getElementById('channelFilter').addEventListener('change', (e) => {
                document.getElementById('notificationFiltersForm').submit();
            });

            // Notification card clicks
            document.querySelectorAll('.notification-card').forEach(card => {
                card.addEventListener('click', () => {
                    console.log('Notification card clicked');
                    const notifId = card.dataset.notificationId;
                    const conversationId = card.dataset.conversationId;
                    this.handleNotificationClick(notifId, conversationId);
                });
            });

            // Mark all as read - delay until DOM is fully rendered
            const self = this;
            setTimeout(() => {
                const markAllBtn = document.getElementById('notificationsPageMarkAllAsReadBtn');
                console.log('🔘 Mark All button found:', markAllBtn);

                if (markAllBtn) {
                    console.log('📍 Button position BEFORE:', markAllBtn.getBoundingClientRect());

                    // Direct onclick handler (most reliable)
                    markAllBtn.onclick = function(e) {
                        console.log('🎯 ONCLICK HANDLER FIRED!');
                        e.preventDefault();
                        e.stopPropagation();
                        self.markAllAsRead();
                        return false;
                    };

                    // Also add click listener
                    markAllBtn.addEventListener('click', function(e) {
                        console.log('🔘 CLICK EVENT FIRED!');
                        e.preventDefault();
                        e.stopPropagation();
                        self.markAllAsRead();
                    }, true);

                    console.log('✅ Mark All as Read event listener attached');
                    console.log('📍 Button position AFTER:', markAllBtn.getBoundingClientRect());
                    console.log('🎨 Button computed style:', window.getComputedStyle(markAllBtn).pointerEvents);
                } else {
                    console.error('❌ Mark All as Read button not found!');
                }
            }, 100); // Wait 100ms for DOM to fully render
        },

        async loadNotifications() {
            this.showLoading();

            try {
                const params = new URLSearchParams({
                    filter: this.currentFilter,
                    page: this.currentPage,
                    per_page: 20
                });

                if (this.currentChannel) {
                    params.append('channel_id', this.currentChannel);
                }

                const response = await fetch(`/notifications/api/all?${params}`);
                const data = await response.json();

                if (data.success) {
                    this.renderNotifications(data.notifications);
                    this.renderPagination(data.pagination);
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
                this.showError();
            }
        },

        renderNotifications(notifications) {
            const container = document.getElementById('notificationsContainer');

            if (notifications.length === 0) {
                this.showEmpty();
                return;
            }

            // Group notifications by date
            const grouped = this.groupByDate(notifications);

            let html = '';
            for (const [dateLabel, notifs] of Object.entries(grouped)) {
                html += `<div class="notification-date-separator">${dateLabel}</div>`;
                html += notifs.map(notif => this.createNotificationCard(notif)).join('');
            }

            container.innerHTML = html;
            container.style.display = 'block';
            document.getElementById('loadingState').style.display = 'none';
            document.getElementById('emptyState').style.display = 'none';

            // Add click handlers
            container.querySelectorAll('.notification-card').forEach(card => {
                card.addEventListener('click', () => {
                    console.log('Notification card clicked');
                    const notifId = card.dataset.notificationId;
                    const conversationId = card.dataset.conversationId;
                    this.handleNotificationClick(notifId, conversationId);
                });
            });
        },

        async handleNotificationClick(notificationId, conversationId) {
            try {
                // Determine CSRF token
                const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

                // Mark as read
                await fetch(`/notifications/api/${notificationId}/mark-as-read`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    }
                });
            } catch (error) {
                console.error('Failed to mark notification as read:', error);
            } finally {
                // Navigate to conversation
                window.location.href = `/conversations/chat?conversation=${conversationId}`;
            }
        },

        async markAllAsRead() {
            // Show confirmation dialog first
            let confirmed = false;
            if (typeof Swal === 'undefined') {
                confirmed = confirm('Are you sure you want to mark all notifications as read?');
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
                confirmed = result.isConfirmed;
            }

            if (!confirmed) {
                return;
            }

            try {
                console.log('🔔 Marking all notifications as read...');
                const csrfTokenMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfTokenMeta ? csrfTokenMeta.getAttribute('content') : '';

                const response = await fetch('/notifications/api/mark-all-as-read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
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
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        window.location.reload();
                    }

                    // Reload page to show updated status
                    window.location.reload();
                } else {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.error || 'Failed to mark notifications as read',
                        });
                    } else {
                        alert(data.error || 'Failed to mark notifications as read');
                    }
                }
            } catch (error) {
                console.error('❌ Exception marking all as read:', error);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'Failed to mark notifications as read',
                    });
                } else {
                    alert(error.message || 'Failed to mark notifications as read');
                }
            }
        }
    };

    // Initialize
    notificationsPage.init();


    
});
</script>
@endsection
