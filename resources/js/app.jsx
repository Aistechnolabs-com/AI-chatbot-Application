import './echo';
import React from 'react';
import { createRoot } from 'react-dom/client';
import NovuInboxComponent from './components/NovuInboxComponent';

// Initialize React-based Novu Notification Inbox
if (window.novuConfig && window.novuConfig.applicationIdentifier && window.novuConfig.subscriberId) {
    const element = document.getElementById('notification-inbox');
    if (element) {
        const root = createRoot(element);
        root.render(
            <NovuInboxComponent 
                applicationIdentifier={window.novuConfig.applicationIdentifier}
                subscriberId={window.novuConfig.subscriberId}
            />
        );
    }

    // Helper function to request notification permission immediately
    async function requestNotificationPermission() {
        console.log('🔔 PWA: Requesting notification permission immediately...');
        
        try {
            if (!('Notification' in window)) {
                console.warn('🔔 PWA: This browser does not support notifications');
                return false;
            }

            if (Notification.permission === 'granted') {
                return true;
            }

            if (Notification.permission === 'denied') {
                return false;
            }

            const permission = await Notification.requestPermission();
            return permission === 'granted';
        } catch (error) {
            console.error('🔔 PWA: Error requesting notification permission:', error);
            return false;
        }
    }

    // Push Notification Registration
    async function registerPush() {
        console.log('Novu: Initializing push registration...');
        try {
            if (!('serviceWorker' in navigator)) return;
            if (!window.messaging) return;

            const permissionGranted = await requestNotificationPermission();
            if (!permissionGranted) return;

            const registration = await navigator.serviceWorker.ready;
            const vapidPublicKey = window.novuConfig.vapidPublicKey;
            
            if (!vapidPublicKey || vapidPublicKey === 'YOUR_VAPID_PUBLIC_KEY') return;

            const currentToken = await window.messaging.getToken({
                vapidKey: vapidPublicKey,
                serviceWorkerRegistration: registration
            });

            if (!currentToken) return;

            await fetch('/notifications/api/register-push-token', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ token: currentToken })
            });
        } catch (error) {
            console.error('Novu: Error during push registration:', error);
        }
    }

    // PWA & Browser load handling
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
        registerPush();
    } else {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => setTimeout(registerPush, 1000));
        } else {
            setTimeout(registerPush, 1000);
        }
    }
}
