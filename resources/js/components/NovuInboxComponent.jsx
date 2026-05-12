import React, { useEffect } from 'react';
import { NovuProvider, Inbox, useCounts } from '@novu/react';

/**
 * Component to handle real-time badge updates using Novu hooks
 * We use 'read: false' filter to ensure the count represents UNREAD notifications.
 * Unlike 'unseen', 'unread' status persists even after opening the notification list.
 */
const BadgeHandler = () => {
    // Fetch count of notifications that are NOT read
    const { counts } = useCounts({ 
        filters: [{ read: false }] 
    });

    useEffect(() => {
        const customBadge = document.getElementById('novuUnreadBadge');
        if (!customBadge) return;

        // The hook returns an array of counts corresponding to the filters
        const unreadCount = counts?.[0]?.count ?? 0;
        
        if (unreadCount > 0) {
            customBadge.textContent = unreadCount > 99 ? '99+' : unreadCount;
            customBadge.style.display = 'flex';
            customBadge.classList.add('pulse');
        } else {
            customBadge.style.display = 'none';
            customBadge.classList.remove('pulse');
        }
        
        console.log('🔔 Novu Unread Count Sync:', unreadCount);
    }, [counts]);

    return null;
};

const NovuInboxComponent = ({ applicationIdentifier, subscriberId }) => {
    
    const resolveChatUrl = (notification) => {
        // New SDK notification structure
        const redirectUrl = notification?.redirect?.url
            || notification?.data?.actionUrl
            || notification?.data?.click_action
            || notification?.data?.url
            || notification?.data?.chatUrl
            || notification?.data?.payload?.url;

        if (typeof redirectUrl === 'string' && redirectUrl.trim() !== '') {
            return redirectUrl;
        }

        const conversationId = notification?.data?.conversationId
            || notification?.data?.conversation_id;

        if (conversationId) {
            return `/conversations/chat?conversation_id=${encodeURIComponent(conversationId)}`;
        }

        return null;
    };

    return (
        <NovuProvider 
            applicationIdentifier={applicationIdentifier} 
            subscriberId={subscriberId}
        >
            <div className="novu-inbox-wrapper" style={{ display: 'inline-flex', alignItems: 'center' }}>
                <Inbox 
                    onNotificationClick={(notification) => {
                        const url = resolveChatUrl(notification);
                        if (url) {
                            window.location.assign(url);
                        }
                    }}
                />
                <BadgeHandler />
            </div>
        </NovuProvider>
    );
};

export default NovuInboxComponent;
