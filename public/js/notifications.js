/**
 * Global Notification System
 * Handles in-app toast and browser/desktop notifications for new messages
 * with channel access control
 */

// Global variables
window.currentUser = null;
window.accessibleChannelIds = [];

// LocalStorage key for muted conversations
const MUTED_CONVERSATIONS_KEY = 'mutedConversations';

/**
 * Initialize notification system
 */
function initializeNotifications() {
    console.log('Initializing notification system...');

    // Request notification permission on page load
    requestNotificationPermission();

    if (typeof window.Echo === 'undefined') {
        console.warn('Echo not available - notifications disabled');
        return;
    }

    // Load user data and accessible channels
    Promise.all([
        loadCurrentUser(),
        loadAccessibleChannels()
    ]).then(() => {
        // Listen for new message notifications
        setupNotificationListener();
        console.log('Global notification listener initialized');
    }).catch(err => {
        console.error('Failed to initialize notifications:', err);
    });
}

/**
 * Load current user data
 */
function loadCurrentUser() {
    return fetch('/api/user')
        .then(res => res.json())
        .then(user => {
            window.currentUser = user;
            console.log('Current user loaded:', user.name);
        });
}

/**
 * Load accessible channels for current user
 */
function loadAccessibleChannels() {
    return fetch('/conversations/api/channels')
        .then(res => res.json())
        .then(data => {
            if (data.success && data.channels) {
                window.accessibleChannelIds = data.channels.map(ch => ch.id);
                console.log('Accessible channels loaded:', window.accessibleChannelIds);
            }
        });
}

/**
 * Setup notification listener on the user's private notification channel
 */
function setupNotificationListener() {
    if (!window.currentUser || !window.currentUser.id) {
        console.warn('Notification listener skipped - current user not loaded');
        return;
    }

    window.Echo.private('notifications.' + window.currentUser.id)
        .listen('.NewMessageNotification', (data) => {
            console.log('New message notification received:', data);

            // Check if user is currently viewing this conversation
            if (isViewingConversation(data.conversation_id)) {
                console.log('Notification suppressed - user is viewing this conversation');
                return;
            }

            // Process and show notification
            handleNotification(data);
        });
}

/**
 * Handle incoming notification
 */
function handleNotification(data) {
    // Check if conversation is muted
    if (isConversationMuted(data.conversation_id)) {
        console.log('Notification suppressed - conversation is muted');
        return;
    }

    const isGroupChat = data.is_group_chat || false;
    const groupName = data.group_name || null;
    const senderName = data.sender_name || data.conversation_name || 'New Message';

    // For group chats: "SenderName — GroupName" or just "SenderName" if no group name
    let displayName = senderName;
    let messageText = truncateText(data.content, 60);

    if (isGroupChat && groupName && groupName !== senderName) {
        displayName = senderName;
        // Prepend group name context to the message for browser notifications
        messageText = '👥 ' + groupName + ': ' + messageText;
    }

    // Check if page is visible/focused
    if (document.hidden || !document.hasFocus()) {
        // Show browser/desktop notification when tab is not visible
        // showBrowserNotification({
        //     title: displayName,
        //     message: messageText,
        //     conversationId: data.conversation_id
        // });
        console.log('Tab is hidden - letting Service Worker (Novu) handle the push notification');
    } else {
        // Show in-app toast notification when tab is visible
        showToastNotification({
            title: displayName,
            message: messageText,
            conversationId: data.conversation_id,
            type: 'info'
        });
        
        // Play notification sound
        playNotificationSound();
    }
}

/**
 * Request browser notification permission
 */
function requestNotificationPermission() {
    if (!('Notification' in window)) {
        console.log('This browser does not support desktop notifications');
        return;
    }

    if (Notification.permission === 'default') {
        Notification.requestPermission().then(permission => {
            console.log('Notification permission:', permission);
        });
    }
}

/**
 * Show browser/desktop notification
 */
function showBrowserNotification({ title, message, conversationId }) {
    if (!('Notification' in window)) {
        console.log('Browser notifications not supported');
        return;
    }

    if (Notification.permission !== 'granted') {
        console.log('Notification permission not granted');
        return;
    }

    const notification = new Notification(title, {
        body: message,
        icon: '/assets/images/favicon.png',
        badge: '/assets/images/favicon.png',
        tag: `conversation-${conversationId}`,
        requireInteraction: false,
        silent: false
    });

    // Handle notification click - focus window and navigate
    notification.onclick = function (event) {
        event.preventDefault();
        window.focus();
        window.location.href = `/conversations/chat?conversation_id=${conversationId}`;
        notification.close();
    };

    // Auto-close after 10 seconds
    setTimeout(() => {
        notification.close();
    }, 10000);

    console.log('Browser notification shown:', title);
}

/**
 * Show in-app toast notification
 */
function showToastNotification({ title, message, conversationId, type = 'info' }) {
    const container = document.getElementById('notificationContainer');
    if (!container) return;

    const notificationId = 'notif-' + Date.now();
    const notification = document.createElement('div');
    notification.className = `notification-toast ${type}`;
    notification.id = notificationId;

    const icon = type === 'info' ? 'mdi-message' :
        type === 'success' ? 'mdi-check-circle' :
            type === 'warning' ? 'mdi-alert' :
                type === 'error' ? 'mdi-alert-circle' : 'mdi-bell';

    notification.innerHTML = `
        <div class="notification-icon">
            <i class="mdi ${icon}"></i>
        </div>
        <div class="notification-content">
            <div class="notification-title">${escapeHtml(title)}</div>
            <div class="notification-message">${parseFormattedText(message)}</div>
            <div class="notification-time">Just now</div>
        </div>
        <button class="notification-close" onclick="closeNotification('${notificationId}')">
            <i class="mdi mdi-close"></i>
        </button>
    `;

    // Click to navigate to conversation
    if (conversationId) {
        notification.style.cursor = 'pointer';
        notification.addEventListener('click', (e) => {
            if (!e.target.closest('.notification-close')) {
                window.location.href = `/conversations/chat?conversation_id=${conversationId}`;
            }
        });
    }

    container.appendChild(notification);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        closeNotification(notificationId);
    }, 5000);
}

/**
 * Close notification toast
 */
function closeNotification(notificationId) {
    const notification = document.getElementById(notificationId);
    if (notification) {
        notification.classList.add('removing');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }
}

/**
 * Check if user has access to the channel for this notification
 */
function hasChannelAccess(notificationData) {
    if (!window.currentUser) return false;

    const userRoles = window.currentUser.roles || [];
    const isSuperAdmin = userRoles.some(role => role.name === 'super_admin');

    // Super admin has access to all channels
    if (isSuperAdmin) {
        return true;
    }

    // For admin and agents, check against their accessible channels
    if (window.accessibleChannelIds && window.accessibleChannelIds.length > 0) {
        return window.accessibleChannelIds.includes(notificationData.channel_id);
    }

    // If we don't have channel data yet, allow notification
    return true;
}

/**
 * Check if user is currently viewing a specific conversation
 */
function isViewingConversation(conversationId) {
    const pathname = window.location.pathname;

    // Pattern 1: /conversations/conversation/{id}
    const conversationMatch = pathname.match(/\/conversations\/conversation\/(\d+)/);
    if (conversationMatch && conversationMatch[1] == conversationId) {
        return true;
    }

    // Pattern 2: Chat page - check multiple indicators
    if (pathname.includes('/conversations/chat')) {
        // Check URL query parameter
        const urlParams = new URLSearchParams(window.location.search);
        const chatConvId = urlParams.get('conversation_id') || urlParams.get('id');
        if (chatConvId && chatConvId == conversationId) {
            return true;
        }

        // Check if there's an active conversation in the chat interface
        if (typeof window.activeConversationId !== 'undefined' && window.activeConversationId == conversationId) {
            return true;
        }
    }

    return false;
}

/**
 * Play notification sound
 */
function playNotificationSound() {
    try {
        const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBTGH0fPTgjMGHm7A7+OZUQ4MV6zn77BdGAw+ltryxnMlBS+Ay/LaizsIHWu+7eeaUQ4MWK7o7rBaFgpFnuDywW4fBjKI0vPTgjMGHm/A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjKI0fPTgzMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4NWK3n7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZURAMWKzn7rBaFgpFn+DywG4fBjGI0fPTgjMGH27A7+OZUQ4NV63n77FbFgpFn+DyvmsfBTKI0vPTgjMGH27A7+OZUQ4M');
        audio.volume = 0.3;
        audio.play().catch(() => { }); // Ignore errors if autoplay is blocked
    } catch (e) {
        console.warn('Could not play notification sound:', e);
    }
}

/**
 * Utility: Truncate text to specified length
 */
function truncateText(text, maxLength) {
    if (!text) return '';
    return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
}

/**
 * Utility: Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// ========================================
// Conversation Mute/Unmute Functions
// ========================================

/**
 * Get all muted conversations from localStorage
 */
function getMutedConversations() {
    try {
        const muted = localStorage.getItem(MUTED_CONVERSATIONS_KEY);
        return muted ? JSON.parse(muted) : [];
    } catch (e) {
        console.error('Error reading muted conversations:', e);
        return [];
    }
}

/**
 * Check if a conversation is muted
 */
function isConversationMuted(conversationId) {
    const mutedConversations = getMutedConversations();
    return mutedConversations.includes(parseInt(conversationId));
}

/**
 * Mute a conversation
 */
function muteConversation(conversationId) {
    try {
        const mutedConversations = getMutedConversations();
        const id = parseInt(conversationId);

        if (!mutedConversations.includes(id)) {
            mutedConversations.push(id);
            localStorage.setItem(MUTED_CONVERSATIONS_KEY, JSON.stringify(mutedConversations));
            console.log(`Conversation ${conversationId} muted`);
            return true;
        }
        return false;
    } catch (e) {
        console.error('Error muting conversation:', e);
        return false;
    }
}

/**
 * Unmute a conversation
 */
function unmuteConversation(conversationId) {
    try {
        const mutedConversations = getMutedConversations();
        const id = parseInt(conversationId);
        const index = mutedConversations.indexOf(id);

        if (index > -1) {
            mutedConversations.splice(index, 1);
            localStorage.setItem(MUTED_CONVERSATIONS_KEY, JSON.stringify(mutedConversations));
            console.log(`Conversation ${conversationId} unmuted`);
            return true;
        }
        return false;
    } catch (e) {
        console.error('Error unmuting conversation:', e);
        return false;
    }
}

/**
 * Toggle mute status for a conversation
 */
function toggleConversationMute(conversationId) {
    if (isConversationMuted(conversationId)) {
        return unmuteConversation(conversationId);
    } else {
        return muteConversation(conversationId);
    }
}

/**
 * Clear all muted conversations
 */
function clearAllMutedConversations() {
    try {
        localStorage.removeItem(MUTED_CONVERSATIONS_KEY);
        console.log('All muted conversations cleared');
        return true;
    } catch (e) {
        console.error('Error clearing muted conversations:', e);
        return false;
    }
}

// Expose functions globally for use in UI
window.notificationControls = {
    isMuted: isConversationMuted,
    mute: muteConversation,
    unmute: unmuteConversation,
    toggle: toggleConversationMute,
    clearAll: clearAllMutedConversations,
    getMuted: getMutedConversations
};

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function () {
    initializeNotifications();
});

